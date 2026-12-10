<?php

namespace Modules\TravelOrder\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\AuthorityMatrix\Services\MatrixStepApproverResolver;
use Modules\MasterManagement\Repositories\DepartmentRepository;
use Modules\MasterManagement\Repositories\MasterDivisionRepository;
use Modules\TravelOrder\Emails\TravelOrderAwaitingApprovalMail;
use Modules\TravelOrder\Emails\TravelOrderDeclinedMail;
use Modules\TravelOrder\Models\TravelOrder;
use Modules\TravelOrder\Repositories\ActivityLogRepository;
use Modules\TravelOrder\Repositories\TravelOrderMatrixRepository;
use Modules\UserManagement\Models\User;
use Modules\UserManagement\Repositories\RoleRepository;
use Modules\UserManagement\Repositories\UserRepository;

class TravelOrderApprovalService
{
    public function __construct(
        private MatrixStepApproverResolver $resolver,
        private UserRepository $userRepository,
        private RoleRepository $roleRepository,
        private DepartmentRepository $departmentRepository,
        private MasterDivisionRepository $divisionRepository,
        private ActivityLogRepository $activityLogRepository,
        private TravelOrderMatrixRepository $matrixRepository
    ) {}

    public function initFlow(TravelOrder $order): void
    {
        $submitter = $this->userRepository->findWithRolesById($order->user_id);
        $submitterRole = $submitter?->roles->first();

        if (! $submitterRole) {
            throw new \RuntimeException('The applicant does not yet have a role.');
        }

        $matrix = $this->matrixRepository->findActiveMatrixForTravelRegion($order->travel_region, $submitter->roles->pluck('id'));

        // Fallback: role tanpa matrix khusus (mis. Admin-GMO) mengikuti flow Sect Head
        if (! $matrix) {
            $sectHeadRoleId = $this->roleRepository->idByName('Sect Head');

            if ($sectHeadRoleId) {
                $matrix = $this->matrixRepository->findActiveMatrixForTravelRegion($order->travel_region, [$sectHeadRoleId]);
            }
        }

        if (! $matrix || $matrix->steps->isEmpty()) {
            throw new \RuntimeException('The "Travel Order" authority matrix has not been created or does not yet have any steps defined.');
        }

        if (! $submitterRole) {
            throw new \RuntimeException('The applicant does not yet have a role.');
        }

        $steps = $matrix->steps->sortBy('step')->values();
        $roleIds = $submitter->roles->pluck('id');
        $ownStep = $steps->filter(fn ($s) => $roleIds->contains($s->role_id))->max('step') ?? 0;
        $stages = $steps->where('step', '>', $ownStep)
            ->map(fn ($stage) => (object) ['role_id' => $stage->role_id, 'matrix_step_id' => $stage->id])
            ->values();

        // Departemen tanpa Dept Head: tahap Dept Head dilewati, Div Head mengambil alih posisinya (data-driven, bukan hardcode)
        $departmentHeadId = $order->department_id === null ? null : $this->departmentRepository->headIdById($order->department_id);

        if ($departmentHeadId === null) {
            $deptHeadRoleId = $this->roleRepository->idByName('Dept Head');
            $divHeadRoleId = $this->roleRepository->idByName('Div Head');

            $hasDivHeadStage = $stages->contains(fn ($stage) => $stage->role_id == $divHeadRoleId);

            $stages = $stages
                ->reject(fn ($stage) => $stage->role_id == $deptHeadRoleId)
                ->when($divHeadRoleId && ! $hasDivHeadStage, fn ($collection) => $collection->prepend((object) ['role_id' => $divHeadRoleId, 'matrix_step_id' => null]))
                ->values();
        }

        if ($stages->isEmpty()) {
            throw new \RuntimeException('There is no approval stage after the requester role.');
        }

        DB::transaction(function () use ($order, $submitter, $submitterRole, $stages) {
            // Riwayat putaran sebelumnya dipertahankan, putaran baru lanjut dari sequence terakhir
            $sequence = ($order->approvals()->max('sequence') ?? 0) + 1;

            $order->approvals()->create(['sequence' => $sequence++, 'role_id' => $submitterRole->id, 'user_id' => $order->user_id, 'status' => 'submitted', 'acted_at' => now()]);

            $this->logActivity($order, $submitter, 'submitted', 'Travel Order submitted', ['role' => $submitterRole->name]);

            foreach ($stages as $stage) {
                $order->approvals()->create(['sequence' => $sequence++, 'role_id' => $stage->role_id, 'authority_matrix_step_id' => $stage->matrix_step_id, 'status' => 'pending']);
            }

            $order->update(['status' => 'awaiting_approval', 'approval_remark' => null]);
            DB::afterCommit(fn () => $this->notifyCurrentApprovers($order));
        });
    }

    private function currentStage(TravelOrder $order)
    {
        if ($order->status !== 'awaiting_approval') {
            return null;
        }

        return $order->approvals()->with('role', 'matrixStep')->where('status', 'pending')->orderBy('sequence')->first();
    }

    private function currentRound(TravelOrder $order): int
    {
        return $this->activityLogRepository->countBySubjectAndEvent($order, 'submitted');
    }

    private function logActivity(TravelOrder $order, ?User $causer, string $event, string $description, array $props = []): void
    {
        // submit membuka round baru, jadi dihitung +1 sebelum lognya dibuat
        $round = max(1, $this->currentRound($order) + ($event === 'submitted' ? 1 : 0));

        activity('travel-order')->performedOn($order)->causedBy($causer)->event($event)->withProperties(array_merge($props, ['round' => $round]))->log($description);
    }

    public function logGmoActivity(TravelOrder $order, User $user, string $event, string $description, array $props = []): void
    {
        $this->logActivity($order, $user, $event, $description, $props);
    }

    public function notifyCurrentApprovers(TravelOrder $order): void
    {
        $stage = $this->currentStage($order);

        if (! $stage) {
            return;
        }

        $order->loadMissing('user');

        foreach ($this->approversOf($order, $stage) as $approver) {
            if ($approver->email) {
                Mail::to($approver->email)->queue(new TravelOrderAwaitingApprovalMail($order, $stage->role->name));
            }
        }
    }

    private function approversOf(TravelOrder $order, $stage)
    {
        $roleName = $stage->role->name;

        // Step matrix dengan pengaturan spesifik (department/section/area/supervisor) -> resolver yang menentukan
        if ($stage->authority_matrix_step_id) {
            $stage->loadMissing('matrixStep.role');

            return $this->resolver->approversFor($stage->matrixStep, $roleName);
        }

        if ($roleName === 'Dept Head') {
            $headId = $this->departmentRepository->headIdById($order->department_id);

            return $headId === null ? new Collection() : $this->userRepository->findByIds([$headId]);
        }

        if ($roleName === 'Div Head') {
            $divisionHeadId = $this->departmentRepository->divisionHeadIdById($order->department_id);
            $division = $divisionHeadId ? $this->divisionRepository->find($divisionHeadId) : null;
            $divisionHeadUserId = $division?->division_head_id;

            return $divisionHeadUserId === null ? new Collection() : $this->userRepository->findByIds([$divisionHeadUserId]);
        }

        return $this->matrixRepository->usersByRoleName($roleName);
    }

    public function canApprove(TravelOrder $order, User $user): bool
    {
        $stage = $this->currentStage($order);

        if (! $stage) {
            return false;
        }

        if ($stage->authority_matrix_step_id) {
            $stage->loadMissing('matrixStep.role');

            return $this->resolver->canAct($stage->matrixStep, $stage->role->name, $user);
        }

        if ($stage->role->name === 'Dept Head') {
            return $this->departmentRepository->isHeadOf($order->department_id, $user->id);
        }

        if ($stage->role->name === 'Div Head') {
            $divisionHeadId = $this->departmentRepository->divisionHeadIdById($order->department_id);

            if ($divisionHeadId === null) {
                return false;
            }

            return $this->divisionRepository->isHeadOf($divisionHeadId, $user->id);
        }

        return $user->hasRole($stage->role->name);
    }

    public function approve(TravelOrder $order, User $user, ?string $note = null): void
    {
        $stage = $this->currentStage($order);

        abort_if(! $stage, 422, 'The Travel Order cannot be processed at the current approval stage.');
        abort_unless($this->canApprove($order, $user), 403, 'You are not allowed to approve this Travel Order.');

        DB::transaction(function () use ($order, $user, $stage, $note) {
            $stage->update(['status' => 'approved', 'user_id' => $user->id, 'note' => $note, 'acted_at' => now()]);

            $hasNext = $order->approvals()->where('status', 'pending')->exists();

            $this->logActivity($order, $user, 'approved', 'Travel Order approved', ['sequence' => $stage->sequence, 'role' => $stage->role->name, 'note' => $note, 'final' => ! $hasNext]);

            if (! $hasNext) {
                $direct = $order->ticket_arrangement === 'Direct Payment' && in_array($order->accommodation_arrangement, ['Direct Payment', 'Not Required'], true);

                $order->update(['status' => $direct ? 'awaiting_gmo_processing' : 'awaiting_gmo_booking_document_issuance']);

                return;
            }

            DB::afterCommit(fn () => $this->notifyCurrentApprovers($order));
        });
    }

    public function reject(TravelOrder $order, User $user, string $remark): void
    {
        $this->decline($order, $user, $remark, 'rejected');
    }

    public function revision(TravelOrder $order, User $user, string $remark): void
    {
        $this->decline($order, $user, $remark, 'revision');
    }

    private function decline(TravelOrder $order, User $user, string $remark, string $status): void
    {
        $remark = trim($remark);
        $stage = $this->currentStage($order);

        abort_if(! $stage, 422, 'The Travel Order cannot be processed at the current approval stage.');
        abort_unless($this->canApprove($order, $user), 403, 'You are not allowed to process this Travel Order.');
        abort_if($remark === '', 422, 'Remark is required.');

        DB::transaction(function () use ($order, $user, $stage, $remark, $status) {
            $stage->update(['status' => $status, 'user_id' => $user->id, 'note' => $remark, 'acted_at' => now()]);

            $this->logActivity($order, $user, $status, "Travel Order {$status}", ['sequence' => $stage->sequence, 'role' => $stage->role->name, 'remark' => $remark]);

            $order->approvals()->where('status', 'pending')->update(['status' => 'cancelled']);
            $order->update(['status' => $status === 'revision' ? 'revision_required' : ($status === 'rejected' ? 'cancelled' : $status), 'approval_remark' => $remark]);

            DB::afterCommit(fn () => $this->notifyRequesterDeclined($order, $user, $stage, $status, $remark));
        });
    }

    private function notifyRequesterDeclined(TravelOrder $order, User $actor, $stage, string $status, string $remark): void
    {
        $requester = $this->userRepository->findUserById($order->user_id);

        if (! $requester?->email) {
            return;
        }

        $roundStart = $order->approvals()->where('status', 'submitted')->max('sequence') ?? 0;

        $ccEmails = $order->approvals()->with('user')->where('status', 'approved')->where('sequence', '>', $roundStart)->get()
            ->pluck('user.email')->filter()->unique()
            ->reject(fn ($email) => strcasecmp($email, $requester->email) === 0 || ($actor->email && strcasecmp($email, $actor->email) === 0))
            ->values()->all();

        $mail = Mail::to($requester->email);

        if (! empty($ccEmails)) {
            $mail->cc($ccEmails);
        }

        $mail->queue(new TravelOrderDeclinedMail($order, $status, $actor->name, $stage->role->name, $remark));
    }

    public function history(TravelOrder $order): array
    {
        return $this->activityLogRepository->getBySubject($order)
            ->map(function ($log) {
                $role = $log->properties->get('role');
                $user = $log->causer;

                if ($user && $role === 'Div Head') {
                    $division = $this->divisionRepository->findHeadDivision($user->id);

                    if ($division) {
                        $divisionName = rtrim(trim($division->division_name), ". \t\n\r\0\x0B");
                        $role = "{$divisionName} (Div.Head)";
                    }
                }

                return [
                    'id' => $log->id, 'event' => $log->event, 'description' => $log->description, 'round' => $log->properties->get('round'),
                    'sequence' => $log->properties->get('sequence'), 'role' => $role, 'note' => $log->properties->get('note'),
                    'remark' => $log->properties->get('remark'), 'evidence' => $log->properties->get('evidence'), 'final' => $log->properties->get('final'),
                    'causer' => $user?->name, 'created_at' => $log->created_at,
                ];
            })
            ->values()->all();
    }
}
