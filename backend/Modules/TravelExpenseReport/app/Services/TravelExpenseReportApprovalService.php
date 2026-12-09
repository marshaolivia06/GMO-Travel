<?php

namespace Modules\TravelExpenseReport\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\AuthorityMatrix\Models\AuthorityMatrix;
use Modules\AuthorityMatrix\Services\MatrixStepApproverResolver;
use Modules\MasterManagement\Models\Department;
use Modules\MasterManagement\Models\MasterDivision;
use Modules\MasterManagement\Models\Section;
use Modules\TravelExpenseReport\Emails\TravelExpenseReportAwaitingApprovalMail;
use Modules\TravelExpenseReport\Emails\TravelExpenseReportProgressMail;
use Modules\TravelExpenseReport\Emails\TravelExpenseReportRevisionMail;
use Modules\TravelExpenseReport\Models\TravelExpenseReport;
use Modules\UserManagement\Models\User;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

// Alur approval TER mengikuti authority matrix "Travel Expense Report" (dinamis sesuai role requester).
// Status per tahap: action check -> awaiting_review_<role>, approve -> awaiting_approval_<role>.
// Semua tahap selesai -> approved; ada yang mengembalikan -> revision_required.
class TravelExpenseReportApprovalService
{
    private const DOCUMENT_TYPE = 'Travel Expense Report';

    public function __construct(private MatrixStepApproverResolver $resolver) {}

    private function resolveMatrix(User $submitter, ?string $travelRegion = null)
    {
        $roleIds = $submitter->roles->pluck('id');

        $matrix = AuthorityMatrix::with(['steps.role', 'steps.section', 'steps.department'])
            ->where('document_type', 'Travel Expense Report')
            ->where('status', 1)
            ->where(function ($query) use ($roleIds) {
                $query->whereNull('requester_role_id')->orWhereIn('requester_role_id', $roleIds);
            })
            // Business trip (Travel Order): matrix dibedakan per travel region -
            // kandidat = matrix region tsb + generic (tanpa region), yang spesifik region diprioritaskan
            ->where(function ($query) use ($travelRegion) {
                $query->whereNull('travel_region')->orWhere('travel_region', '');
                if ($travelRegion) {
                    $query->orWhere('travel_region', $travelRegion);
                }
            })
            // matrix spesifik region diprioritaskan - COALESCE agar baris NULL tidak
            // ikut mengganggu urutan (NULL = 'x' menghasilkan NULL yang diurutkan
            // paling depan saat DESC di PostgreSQL, tidak seperti MySQL)
            ->when($travelRegion, fn ($query) => $query->orderByRaw("(COALESCE(travel_region, '') = ?) DESC", [$travelRegion]))
            // matrix spesifik requester role diprioritaskan di atas matrix generik
            ->orderByRaw('requester_role_id IS NULL')
            ->first();

        if (! $matrix || $matrix->steps->isEmpty()) {
            throw new \RuntimeException('The "Travel Expense Report" authority matrix has not been created or does not yet have any steps defined.');
        }

        return $matrix->steps->sortBy('step')->values();
    }

    // Validasi awal: matrix harus tersedia sebelum TER dipersist - matrix belum ada -> gagal dengan pesan jelas
    public function assertMatrixFor(User $submitter, ?string $travelRegion = null): void
    {
        $this->resolveMatrix($submitter, $travelRegion);
    }

    // Region matrix untuk TER annual ticket: dari hire_region karyawan (null = Domestic).
    // Memakai matrix spesifik wilayah, bukan matrix generik - mis. Dept Head Singapore
    // = GMO -> Operation Control -> Div Head -> Finance (tanpa President Director).
    public function travelRegionForAnnualTicket(User $user): string
    {
        return match (strtolower(trim($user->hire_region ?? ''))) {
            'singapore' => 'Singapore',
            'overseas' => 'Overseas',
            default => 'Domestic',
        };
    }

    // Special case: departemen pemohon tidak punya Dept Head -> tahap Dept Head dilewati.
    // Posisi Div Head di TER berada di belakang: setelah GMO & OC, tepat sebelum blok Finance
    // (beda dengan Travel Order yang di depan). Untuk Overseas, Presdir mengikuti setelah Div Head
    // karena step-nya sudah ada di matrix. (data-driven, bukan hardcode user tertentu)
    private function applyMissingDeptHeadCase($stages, User $submitter)
    {
        $department = $this->submitterDepartment($submitter);

        if (! $department || $department->dept_head_id) {
            return $stages;
        }

        $deptHeadRoleId = Role::where('name', 'Dept Head')->value('id');
        $divHeadRoleId = Role::where('name', 'Div Head')->value('id');

        // BaseCollection: stage Div Head pengganti berupa stdClass (bukan model),
        // sedangkan merge() Eloquent Collection mengindeks item per model key
        $filtered = collect($stages)
            ->reject(fn ($stage) => $stage->role_id == $deptHeadRoleId)
            ->values();

        if (! $divHeadRoleId || $filtered->contains(fn ($stage) => $stage->role_id == $divHeadRoleId)) {
            return $filtered;
        }

        // Sisipkan Div Head tepat sebelum blok Finance - jika blok Finance tidak ditemukan, paling belakang
        $divHeadStage = (object) ['role_id' => $divHeadRoleId, 'matrix_step_id' => null, 'action_type' => 'approve'];
        $index = $filtered->search(fn ($stage) => $this->isFinanceStage($stage));

        if ($index === false) {
            return $filtered->push($divHeadStage)->values();
        }

        return $filtered->slice(0, $index)
            ->push($divHeadStage)
            ->merge($filtered->slice($index))
            ->values();
    }

    // Tahap Finance: step matrix dengan unit Finance (department/section/area mengandung "finance")
    private function isFinanceStage($stage): bool
    {
        $haystack = strtolower(trim(
            ($stage->section?->name ?? '').' '.
            ($stage->department?->name ?? '').' '.
            ($stage->area ?? '')
        ));

        return str_contains($haystack, 'finance');
    }

    // Departemen pemohon: dept head/admin -> dept-nya, section head -> dept dari section-nya
    // (mirip resolveDepartmentLock TravelOrder - TER tidak menyimpan department_id)
    private function submitterDepartment(User $employee): ?Department
    {
        $department = Department::query()
            ->where('status', 1)
            ->where(fn ($query) => $query
                ->where('dept_admin_id', $employee->id)
                ->orWhere('dept_head_id', $employee->id))
            ->first();

        return $department
            ?? Section::query()
                ->where('section_head_id', $employee->id)
                ->where('status', 1)
                ->whereHas('department', fn ($query) => $query->where('status', 1))
                ->first()
                ?->department;
    }

    // Divisi pemohon dari departemen hasil submitterDepartment
    private function submitterDivision(?Department $department): ?MasterDivision
    {
        return $department?->division_head_id ? MasterDivision::find($department->division_head_id) : null;
    }

    public function initFlow(TravelExpenseReport $report): void
    {
        $submitter = User::with('roles')->find($report->employee_id);
        $submitterRole = $submitter?->roles->first();

        if (! $submitterRole) {
            throw new \RuntimeException('The applicant does not yet have a role.');
        }

        // Business trip (TO): alur mengikuti matrix per travel region.
        // Annual ticket: region dari hire_region karyawan (null = Domestic).
        $travelRegion = $report->travel_order_id
            ? $report->loadMissing('travelOrder')->travelOrder?->travel_region
            : $this->travelRegionForAnnualTicket($report->loadMissing('annualTicket.employee')->annualTicket->employee);
        $stages = $this->resolveMatrix($submitter, $travelRegion);

        // Special case (sama dengan Travel Order): departemen pemohon tanpa Dept Head ->
        // tahap Dept Head dilewati, Div Head mengambil alih posisinya (mis. Sect Head Werehouse)
        $stages = $this->applyMissingDeptHeadCase($stages, $submitter);

        if ($stages->isEmpty()) {
            throw new \RuntimeException('There is no approval stage after the requester role.');
        }

        DB::transaction(function () use ($report, $submitterRole, $stages) {
            // Riwayat putaran sebelumnya dipertahankan, putaran baru lanjut dari sequence terakhir
            $sequence = ($report->approvals()->max('sequence') ?? 0) + 1;

            $report->approvals()->create(['sequence' => $sequence++, 'role_id' => $submitterRole->id, 'user_id' => $report->employee_id, 'status' => 'submitted', 'action_type' => null, 'acted_at' => now()]);

            foreach ($stages as $stage) {
                $report->approvals()->create([
                    'sequence' => $sequence++,
                    // Stage hasil special case (Div Head pengganti) tanpa step matrix -> null
                    'authority_matrix_step_id' => $stage->matrix_step_id ?? ($stage->id ?? null),
                    'action_type' => $stage->action_type,
                    'role_id' => $stage->role_id,
                    'status' => 'pending',
                ]);
            }

            $report->update(['status' => $this->statusForStage($stages->first())]);

            // Email "menunggu approval" ke approver tahap pertama dikirim setelah commit
            DB::afterCommit(fn () => $this->notifyCurrentApprovers($report));
        });

        $this->logActivity($report, $submitter, 'submitted', 'Travel Expense Report submitted', ['role' => $submitterRole->name]);
    }

    // Singkatan unit organisasi untuk slug status - tambahkan unit lain di sini
    private const STATUS_ABBREVIATIONS = [
        'Operation Control' => 'oc',
    ];

    private function statusForStage($stage): string
    {
        $prefix = $stage->action_type === 'approve' ? 'awaiting_approval' : 'awaiting_review';

        // Sumber nama status: unit organisasi step (section > area > department), fallback nama role
        $step = $stage->matrixStep ?? $stage;
        $source = $step->section?->name
            ?? (filled($step->area) ? $step->area : null)
            ?? $step->department?->name
            ?? $stage->role?->name
            ?? '';

        $source = self::STATUS_ABBREVIATIONS[$source] ?? $source;

        // Normalisasi: "Admin-GMO" maupun "Admin GMO" sama-sama menjadi admin_gmo
        $slug = preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($source)));

        // Role "Admin-GMO" cukup ditulis gmo sesuai label status yang diharapkan
        if ($slug === 'admin_gmo') {
            $slug = 'gmo';
        }

        return $prefix.'_'.trim($slug, '_');
    }

    public function currentStage(TravelExpenseReport $report)
    {
        if (! str_starts_with($report->status, 'awaiting_')) {
            return null;
        }

        return $report->approvals()->with('role', 'matrixStep.section', 'matrixStep.department')->where('status', 'pending')->orderBy('sequence')->first();
    }

    public function currentRound(TravelExpenseReport $report): int
    {
        return Activity::where('log_name', 'travel-expense-report')
            ->where('subject_type', $report->getMorphClass())
            ->where('subject_id', $report->id)
            ->where('event', 'submitted')
            ->count();
    }

    // Activity log TER - submit membuka round baru
    public function logActivity(TravelExpenseReport $report, ?User $causer, string $event, string $description, array $props = []): void
    {
        $round = max(1, $this->currentRound($report) + ($event === 'submitted' ? 1 : 0));

        activity('travel-expense-report')
            ->performedOn($report)
            ->causedBy($causer)
            ->event($event)
            ->withProperties(array_merge($props, ['round' => $round]))
            ->log($description);
    }

    public function canProcess(TravelExpenseReport $report, User $user): bool
    {
        $stage = $this->currentStage($report);

        if (! $stage) {
            return false;
        }

        // Mengikuti pengaturan step matrix: section/department/area/supervisor spesifik
        // menentukan siapa approver-nya; step tanpa batasan -> semua pemilik role
        $stage->loadMissing('matrixStep.section', 'matrixStep.department');

        // Stage tanpa step matrix (hasil special case departemen tanpa Dept Head) ->
        // approver ditentukan dari struktur organisasi pemohon, bukan resolver matrix
        if (! $stage->matrixStep) {
            $roleName = $stage->role->name;
            $department = $this->submitterDepartment($report->employee);

            if ($roleName === 'Div Head') {
                $division = $this->submitterDivision($department);

                return $division && $division->division_head_id == $user->id;
            }

            if ($roleName === 'Dept Head') {
                return Department::where('id', $department?->id)->where('dept_head_id', $user->id)->exists();
            }

            return $user->hasRole($roleName);
        }

        return $this->resolver->canAct($stage->matrixStep, $stage->role->name, $user);
    }

    public function check(TravelExpenseReport $report, User $user, ?string $note = null): void
    {
        $this->advance($report, $user, 'check', 'checked', 'Travel Expense Report checked', $note);
    }

    public function approve(TravelExpenseReport $report, User $user, ?string $note = null): void
    {
        $this->advance($report, $user, 'approve', 'approved', 'Travel Expense Report approved', $note);
    }

    private function advance(TravelExpenseReport $report, User $user, string $expectedAction, string $status, string $description, ?string $note = null): void
    {
        $stage = $this->currentStage($report);

        abort_if(! $stage, 422, 'The Travel Expense Report cannot be processed at the current stage.');
        abort_if($stage->action_type !== $expectedAction, 422, 'The current stage requires a "'.$expectedAction.'" action.');
        abort_unless($this->canProcess($report, $user), 403, 'You are not allowed to process this Travel Expense Report.');

        DB::transaction(function () use ($report, $user, $stage, $status, $description, $note) {
            $stage->update(['status' => $status, 'user_id' => $user->id, 'note' => $note, 'acted_at' => now()]);

            $next = $report->approvals()->with('role')->where('status', 'pending')->orderBy('sequence')->first();

            $this->logActivity($report, $user, $status, $description, [
                'sequence' => $stage->sequence,
                'role' => $stage->role->name,
                'note' => $note,
                'final' => ! $next,
            ]);

            if ($next) {
                $report->update(['status' => $this->statusForStage($next)]);
            } else {
                // Semua step matrix selesai -> claim approved
                $report->update(['status' => TravelExpenseReport::STATUS_APPROVED]);
            }

            // Email dikirim hanya setelah transaksi commit:
            // approver tahap berikutnya (jika ada) + update progres ke requestor
            DB::afterCommit(function () use ($report, $user, $stage, $status, $next) {
                if ($next) {
                    $this->notifyCurrentApprovers($report);
                }

                $this->notifyRequesterProgress($report, $user, $stage, $status);
            });
        });
    }

    public function revision(TravelExpenseReport $report, User $user, string $remark): void
    {
        $stage = $this->currentStage($report);

        abort_if(! $stage, 422, 'The Travel Expense Report cannot be processed at the current stage.');
        abort_unless($this->canProcess($report, $user), 403, 'You are not allowed to process this Travel Expense Report.');
        abort_if(trim($remark) === '', 422, 'Remark is required.');

        DB::transaction(function () use ($report, $user, $stage, $remark) {
            $stage->update(['status' => 'revision', 'user_id' => $user->id, 'note' => $remark, 'acted_at' => now()]);

            $this->logActivity($report, $user, 'revision', 'Travel Expense Report returned for revision', ['sequence' => $stage->sequence, 'role' => $stage->role->name, 'remark' => $remark]);

            $report->approvals()->where('status', 'pending')->update(['status' => 'cancelled']);
            $report->update(['status' => TravelExpenseReport::STATUS_REVISION_REQUIRED]);

            DB::afterCommit(fn () => $this->notifyRequesterRevision($report, $user, $stage, $remark));
        });
    }

    // ===== Notifikasi email =====

    // Email "menunggu approval Anda" ke approver tahap berjalan - dipanggil setelah submit & setelah check/approve
    public function notifyCurrentApprovers(TravelExpenseReport $report): void
    {
        $stage = $this->currentStage($report);

        if (! $stage) {
            return;
        }

        $report->loadMissing('employee');

        foreach ($this->approversOf($report, $stage) as $approver) {
            if ($approver?->email) {
                Mail::to($approver->email)->queue(new TravelExpenseReportAwaitingApprovalMail($report, $stage->role->name));
            }
        }
    }

    private function approversOf(TravelExpenseReport $report, $stage)
    {
        $stage->loadMissing('role', 'matrixStep');

        // Stage tanpa step matrix (hasil special case departemen tanpa Dept Head) ->
        // kirim email ke approver struktur organisasi pemohon (div head / dept head)
        if (! $stage->matrixStep) {
            $roleName = $stage->role->name;
            $department = $this->submitterDepartment($report->employee);

            if ($roleName === 'Div Head') {
                return User::whereKey($this->submitterDivision($department)?->division_head_id)->get();
            }

            if ($roleName === 'Dept Head') {
                return User::whereKey($department?->dept_head_id)->get();
            }

            return User::role($roleName)->get();
        }

        // Step matrix TER selalu punya authority_matrix_step_id, resolver menentukan approver-nya
        return $this->resolver->approversFor($stage->matrixStep, $stage->role->name);
    }

    // Email progres ke requestor - TO: requestor, CC: rantai atasan sesuai tahap yang baru selesai
    private function notifyRequesterProgress(TravelExpenseReport $report, User $actor, $stage, string $status): void
    {
        $requestor = $report->employee;

        if (! $requestor?->email) {
            return;
        }

        $mail = Mail::to($requestor->email);

        $ccEmails = $this->ccEmailsForStage($requestor, $stage);

        if (! empty($ccEmails)) {
            $mail->cc($ccEmails);
        }

        $mail->queue(new TravelExpenseReportProgressMail($report, $actor->name, $stage->role->name, $status, $stage->note));
    }

    // Email revisi ke requestor - TO: requestor, CC: hanya Superintendent/Ass. Manager (section leadership)
    private function notifyRequesterRevision(TravelExpenseReport $report, User $actor, $stage, string $remark): void
    {
        $requestor = $report->employee;

        if (! $requestor?->email) {
            return;
        }

        $mail = Mail::to($requestor->email);

        $ccEmails = $this->requesterOrgChain($requestor)['leadership']
            ->pluck('email')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (! empty($ccEmails)) {
            $mail->cc($ccEmails);
        }

        $mail->queue(new TravelExpenseReportRevisionMail($report, $actor->name, $stage->role->name, $remark));
    }

    // Jenis tahap dari step matrix yang selesai - dasar penentuan daftar CC
    private function stageType($stage): string
    {
        $roleName = strtolower(trim($stage->role->name ?? ''));
        $departmentName = strtolower(trim(
            $stage->matrixStep?->department?->name
            ?? $stage->matrixStep?->section?->department?->name
            ?? ''
        ));

        return match (true) {
            in_array($roleName, ['admin-gmo', 'admin_gmo', 'gmo'], true) => 'gmo',
            $roleName === 'dept head' => 'manager',
            $roleName === 'div head' => 'director',
            str_starts_with($roleName, 'president') => 'presdir',
            $departmentName === 'operation control' => 'oc',
            default => 'finance',
        };
    }

    // Daftar CC email progres per tahap (mengikuti flow TER yang disepakati):
    // - GMO / Manager / Finance & Treasury -> Superintendent/Ass. Manager saja
    // - Operation Control / Div Head       -> + Manager (Dept Head)
    // - President Director                 -> + Manager + Director (Div Head)
    private function ccEmailsForStage(User $requestor, $stage): array
    {
        $stage->loadMissing('matrixStep.section.department', 'matrixStep.department');

        $chain = $this->requesterOrgChain($requestor);

        $recipients = match ($this->stageType($stage)) {
            'presdir' => [$chain['leadership'], $chain['manager'], $chain['director']],
            'oc', 'director' => [$chain['leadership'], $chain['manager']],
            default => [$chain['leadership']],
        };

        return collect($recipients)
            ->flatMap(fn ($group) => $group instanceof Collection ? $group : collect([$group]))
            ->filter(fn ($user) => $user && $user->email)
            ->pluck('email')
            ->unique()
            ->values()
            ->all();
    }

    // Rantai atasan organisasi requestor untuk kebutuhan CC email:
    // - leadership: Superintendent (supervisor) & Ass. Manager (sect head) pada section requestor
    // - manager:    Dept Head dari department requestor
    // - director:   Div Head dari division requestor
    private function requesterOrgChain(User $requestor): array
    {
        // Section tempat requestor menjadi pimpinan (sect head / supervisor)
        $sections = Section::query()
            ->where('status', 1)
            ->where(fn ($query) => $query
                ->where('section_head_id', $requestor->id)
                ->orWhere('supervisor_id', $requestor->id))
            ->get();

        // Requestor bukan pimpinan section (mis. Dept Head) -> pakai section-section di departemen-nya
        if ($sections->isEmpty()) {
            $departmentId = Department::query()->where('status', 1)->where('dept_head_id', $requestor->id)->value('id');

            if ($departmentId) {
                $sections = Section::query()->where('status', 1)->where('department_id', $departmentId)->get();
            }
        }

        $leadershipIds = $sections
            ->flatMap(fn (Section $section) => [$section->supervisor_id, $section->section_head_id])
            ->filter()
            ->unique()
            ->values();

        $leadership = $leadershipIds->isEmpty()
            ? collect()
            : User::query()->whereIn('id', $leadershipIds)->where('status', 1)->get();

        $department = $sections->first()?->department;

        $manager = filled($department?->dept_head_id) && (int) $department->dept_head_id !== (int) $requestor->id
            ? User::find($department->dept_head_id)
            : null;

        $director = null;

        if (filled($department?->division_head_id)) {
            $directorId = MasterDivision::where('id', $department->division_head_id)->value('division_head_id');

            $director = filled($directorId) && (int) $directorId !== (int) $requestor->id
                ? User::find($directorId)
                : null;
        }

        return ['leadership' => $leadership, 'manager' => $manager, 'director' => $director];
    }

    public function latestRoundApprovals(TravelExpenseReport $report)
    {
        // Urutkan berdasarkan sequence (requested + tahap matrix sesuai urutan alur) -
        // tanpa ORDER BY urutan baris dari database tidak dijamin, PDF bisa tampil acak
        $approvals = $report->approvals()
            ->with(['role', 'user', 'matrixStep.section', 'matrixStep.department'])
            ->orderBy('sequence')
            ->get();
        $lastSubmitted = $approvals->where('status', 'submitted')->max('sequence');

        return $lastSubmitted === null ? $approvals : $approvals->where('sequence', '>=', $lastSubmitted)->values();
    }
}
