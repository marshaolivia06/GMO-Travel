<?php

namespace Modules\AnnualTicket\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Modules\AnnualTicket\Emails\AnnualTicketBookingCompletedMail;
use Modules\AnnualTicket\Models\AnnualTicket;
use Modules\AnnualTicket\Models\AnnualTicketBooking;
use Modules\AnnualTicket\Models\AnnualTicketEmail;
use Modules\AnnualTicket\Models\AnnualTicketLegCancellation;
use Modules\AnnualTicket\Repositories\ActivityLogRepository;
use Modules\AnnualTicket\Repositories\AnnualTicketBookingDocumentRepository;
use Modules\AnnualTicket\Repositories\AnnualTicketEmailRepository;
use Modules\AnnualTicket\Repositories\AnnualTicketFareReferenceAttachmentRepository;
use Modules\AnnualTicket\Repositories\AnnualTicketFareReferenceRepository;
use Modules\AnnualTicket\Repositories\AnnualTicketLegCancellationRepository;
use Modules\AnnualTicket\Repositories\AnnualTicketRepository;
use Modules\MasterManagement\Models\Department;
use Modules\MasterManagement\Models\MasterDivision;
use Modules\MasterManagement\Models\Section;
use Modules\MasterManagement\Repositories\DepartmentRepository;
use Modules\MasterManagement\Repositories\MasterDivisionRepository;
use Modules\MasterManagement\Repositories\SectionRepository;
use Modules\UserManagement\Models\User;

class AnnualTicketService
{
    public function __construct(private AnnualTicketRepository $repository, private AnnualTicketApprovalService $approvalService, private SectionRepository $sectionRepository, private DepartmentRepository $departmentRepository, private MasterDivisionRepository $divisionRepository, private AnnualTicketFareReferenceRepository $fareReferenceRepository, private AnnualTicketFareReferenceAttachmentRepository $fareReferenceAttachmentRepository, private AnnualTicketBookingDocumentRepository $bookingDocumentRepository, private AnnualTicketLegCancellationRepository $legCancellationRepository, private AnnualTicketEmailRepository $emailRepository, private ActivityLogRepository $activityLogRepository) {}

    /** @return Collection<int, AnnualTicket> */
    public function listFor(User $user)
    {
        $departmentCache = [];

        return $this->repository->allVisibleFor($user)->each(function (AnnualTicket $ticket) use ($user, &$departmentCache) {
            $stage = $this->approvalService->currentStage($ticket);
            $ticket->loadMissing('approvals.role');
            $stageAction = $stage?->action_type ?? ($ticket->status === 'awaiting_cancellation_finalization_gmo' ? 'finalization' : null);
            $ticket->setAttribute('can_process', $this->approvalService->canProcess($ticket, $user));
            $ticket->setAttribute('is_owner', $ticket->employee_id === $user->id);
            $ticket->setAttribute('can_gmo_process', $this->canGmoProcess($ticket, $user));
            $ticket->setAttribute('can_gmo_summary', $user->hasRole('Admin-GMO') && in_array($ticket->status, AnnualTicketRepository::GMO_MANAGEABLE_STATUSES, true));
            $ticket->setAttribute('stage_action', $stageAction);
            $ticket->setAttribute('stage_role', $stage?->role?->name ?? ($stageAction === 'finalization' ? 'Admin-GMO' : null));
            $ticket->setAttribute('department_name', $this->employeeDepartmentName($ticket->employee_id, $departmentCache));
        });
    }

    public function findFor(User $user, int $id): AnnualTicket
    {
        $ticket = $this->repository->findByIdFor($user, $id);
        $stage = $this->approvalService->currentStage($ticket);
        $ticket->loadMissing('approvals.role');
        $stageAction = $stage?->action_type ?? ($ticket->status === 'awaiting_cancellation_finalization_gmo' ? 'finalization' : null);
        $ticket->setAttribute('can_process', $this->approvalService->canProcess($ticket, $user));
        $ticket->setAttribute('is_owner', $ticket->employee_id === $user->id);
        $ticket->setAttribute('can_gmo_process', $this->canGmoProcess($ticket, $user));
        $ticket->setAttribute('can_gmo_summary', $user->hasRole('Admin-GMO') && in_array($ticket->status, AnnualTicketRepository::GMO_MANAGEABLE_STATUSES, true));
        $ticket->setAttribute('stage_action', $stageAction);
        $ticket->setAttribute('stage_role', $stage?->role?->name ?? ($stageAction === 'finalization' ? 'Admin-GMO' : null));
        $ticket->setAttribute('department_name', $this->employeeDepartmentName($ticket->employee_id));

        return $ticket;
    }

    /** @param array<int, string|null> $cache */
    private function employeeDepartmentName(int $employeeId, array &$cache = []): ?string
    {
        if (array_key_exists($employeeId, $cache)) {
            return $cache[$employeeId];
        }

        $department = $this->sectionRepository->findHeadSectionWithDepartment($employeeId)?->department
            ?? $this->departmentRepository->findByHead($employeeId)
            ?? $this->departmentRepository->findByAdmin($employeeId);

        return $cache[$employeeId] = $department?->name;
    }

    public function canGmoProcess(AnnualTicket $ticket, User $user): bool
    {
        return $user->hasRole('Admin-GMO') && in_array($ticket->status, ['awaiting_fare_reference_gmo', 'awaiting_ticket_processing'], true);
    }

    /**
     * @param  array<int, array<string, mixed>>  $fareReferences
     * @param  array<int, UploadedFile>  $attachments
     * @param  array<string, mixed>  $booking
     * @param  array<string, mixed>  $email
     */
    public function processByGmo(User $user, int $id, ?string $note = null, array $fareReferences = [], array $attachments = [], array $booking = [], ?UploadedFile $eTicket = null, array $email = []): AnnualTicket
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        abort_unless($user->hasRole('Admin-GMO'), 403, 'You are not allowed to process this Annual Ticket.');
        abort_unless($ticket->status !== 'processed_by_gmo', 422, 'The Annual Ticket has already been processed.');
        abort_unless(in_array($ticket->status, AnnualTicketRepository::GMO_STATUSES, true), 422, 'The Annual Ticket is not at the GMO processing stage.');

        $bookedByCompany = $ticket->ticket_arrangement === 'Booked by Company';

        if ($bookedByCompany) {
            $errors = [];

            if (! isset($booking['amount']) || (float) $booking['amount'] <= 0) {
                $errors['booking_amount'] = ['The booking amount is required.'];
            }

            if (! $eTicket && ! $ticket->booking?->e_ticket_path) {
                $errors['e_ticket'] = ['The E-Ticket / Travel Document is required.'];
            }

            if (empty($email['to']) || empty($email['subject']) || empty($email['message'])) {
                $errors['email'] = ['Recipient, subject, and message are required.'];
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
        }

        $newFiles = [];
        $newDocuments = [];

        try {
            $ticket = DB::transaction(function () use ($ticket, $user, $note, $fareReferences, $attachments, $booking, $eTicket, $bookedByCompany, &$newFiles, &$newDocuments) {
                $ticket->update(['status' => 'processed_by_gmo']);

                $this->approvalService->logActivity($ticket, $user, 'processed', 'Annual Ticket processed by GMO', ['role' => 'Admin-GMO', 'note' => $note, 'final' => true]);

                foreach ($fareReferences as $reference) {
                    $this->fareReferenceRepository->updateOrCreate(['request_id' => $ticket->id, 'direction' => $reference['direction']], ['operator_name' => $reference['operator_name'], 'fare_amount' => $reference['fare_amount'], 'currency' => $reference['currency'] ?? 'IDR', 'created_by' => $user->id]);
                }

                foreach ($attachments as $file) {
                    $path = $file->store('annual-tickets/fare-references', 'public');

                    $this->fareReferenceAttachmentRepository->create(['request_id' => $ticket->id, 'file_path' => $path, 'created_by' => $user->id]);
                }

                if ($bookedByCompany) {
                    $ticketBooking = $ticket->booking ?? new AnnualTicketBooking(['request_id' => $ticket->id]);

                    $bookingAttributes = [
                        'amount_currency' => $booking['currency'] ?? 'IDR',
                        'amount' => $booking['amount'],
                        'created_by' => $user->id,
                    ];

                    if ($eTicket) {
                        $originalName = $eTicket->getClientOriginalName();
                        $path = $eTicket->store('annual-tickets/e-tickets', 'public');

                        if ($path === false) {
                            throw new \RuntimeException('Failed to store the E-Ticket.');
                        }

                        $newFiles[] = $path;
                        $newDocuments[] = ['path' => $path, 'name' => $originalName];
                        $bookingAttributes['e_ticket_path'] = $path;

                        $this->bookingDocumentRepository->create(['request_id' => $ticket->id, 'file_path' => $path, 'original_name' => $originalName, 'created_by' => $user->id]);
                    }

                    $ticketBooking->fill($bookingAttributes)->save();
                }

                return $ticket->refresh()->load(['legs', 'fareReferences', 'fareReferenceAttachments', 'booking', 'bookingDocuments', 'legCancellations', 'emails']);
            });
        } catch (\Throwable $exception) {
            foreach ($newFiles as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        if ($bookedByCompany) {
            $this->sendBookingEmail($ticket, $user, $email, $newDocuments);
        }

        return $ticket;
    }

    /** @param array<int, UploadedFile> $documents */
    public function updateBookingDocuments(User $user, int $id, array $documents = []): AnnualTicket
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        abort_unless($user->hasRole('Admin-GMO'), 403, 'You are not allowed to update this Annual Ticket documents.');
        abort_unless(in_array($ticket->status, AnnualTicketRepository::GMO_MANAGEABLE_STATUSES, true), 422, 'Documents can only be updated after GMO processing.');

        $newFiles = [];
        $newDocuments = [];

        try {
            DB::transaction(function () use ($ticket, $user, $documents, &$newFiles, &$newDocuments) {
                foreach ($documents as $file) {
                    $originalName = $file->getClientOriginalName();
                    $path = $file->store('annual-tickets/booking-documents', 'public');

                    if (! $path) {
                        throw new \RuntimeException('Failed to store the document.');
                    }

                    $newFiles[] = $path;
                    $newDocuments[] = ['path' => $path, 'name' => $originalName];

                    $this->bookingDocumentRepository->create(['request_id' => $ticket->id, 'file_path' => $path, 'original_name' => $originalName, 'created_by' => $user->id]);
                }
            });
        } catch (\Throwable $exception) {
            foreach ($newFiles as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        $ticket = $ticket->refresh()->load(['legs', 'employee.employee', 'fareReferences', 'fareReferenceAttachments', 'booking', 'bookingDocuments', 'legCancellations', 'emails']);

        $this->approvalService->logActivity($ticket, $user, 'booking_documents_updated', 'Issued Travel Document Updated', ['role' => 'Admin-GMO', 'count' => count($newFiles), 'documents' => $this->documentPayload($newDocuments)]);

        $employeeEmail = $ticket->employee?->email;

        if ($employeeEmail) {
            $this->sendBookingEmail($ticket, $user, ['to' => [$employeeEmail], 'subject' => "Annual Ticket {$ticket->document_number} - New Travel Document Issued", 'message' => 'The following travel document(s) have been issued for your Annual Ticket and are attached to this email.'], $newDocuments);
        }

        return $ticket;
    }

    /** @param array<string, mixed> $data */
    public function cancelLeg(User $user, int $id, int $legId, array $data, ?UploadedFile $confirmationFile = null): AnnualTicketLegCancellation
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        abort_unless($user->hasRole('Admin-GMO'), 403, 'You are not allowed to cancel this ticket.');
        abort_unless(in_array($ticket->status, AnnualTicketRepository::GMO_MANAGEABLE_STATUSES, true), 422, 'Tickets can only be cancelled after GMO processing.');

        $leg = $ticket->legs()->whereKey($legId)->first();

        abort_unless($leg !== null, 422, 'The selected travel leg was not found.');
        abort_if($leg->cancellation()->exists(), 422, 'This ticket has already been cancelled.');

        $validated = Validator::make($data, ['reason' => ['required', 'string', 'max:2000'], 'refund_status' => ['required', 'in:Fully Refund,Partially Refunded,Pending Refund,No Refund'], 'original_amount' => ['required', 'numeric', 'min:1'], 'refund_amount' => ['nullable', 'numeric', 'min:0'], 'non_refundable_amount' => ['nullable', 'numeric', 'min:0']])->validate();

        $originalAmount = (float) $validated['original_amount'];
        $refundAmount = (float) ($validated['refund_amount'] ?? 0);
        $nonRefundableAmount = (float) ($validated['non_refundable_amount'] ?? 0);

        if ($validated['refund_status'] === 'Fully Refund') {
            $refundAmount = $originalAmount;
            $nonRefundableAmount = 0;
        } elseif ($validated['refund_status'] === 'No Refund') {
            $refundAmount = 0;
            $nonRefundableAmount = $originalAmount;
        } elseif ($validated['refund_status'] === 'Pending Refund') {
            $refundAmount = 0;
            $nonRefundableAmount = 0;
        }

        abort_if($refundAmount + $nonRefundableAmount > $originalAmount, 422, 'Refund and non-refundable amounts cannot exceed the original amount.');

        $confirmationPath = null;

        try {
            if ($confirmationFile) {
                $confirmationPath = $confirmationFile->store('annual-tickets/cancellations', 'public');

                if (! $confirmationPath) {
                    throw new \RuntimeException('Failed to store the cancellation confirmation.');
                }
            }

            $cancellation = DB::transaction(function () use ($ticket, $leg, $user, $validated, $originalAmount, $refundAmount, $nonRefundableAmount, $confirmationPath) {
                $cancellation = $this->legCancellationRepository->create(['request_id' => $ticket->id, 'leg_id' => $leg->id, 'reason' => $validated['reason'], 'refund_status' => $validated['refund_status'], 'currency' => $ticket->booking?->amount_currency ?? 'IDR', 'original_amount' => $originalAmount, 'refund_amount' => $refundAmount, 'non_refundable_amount' => $nonRefundableAmount, 'confirmation_file' => $confirmationPath, 'processed_by' => $user->id]);

                $ticket->update(['status' => 'partially_cancelled']);

                return $cancellation;
            });
        } catch (\Throwable $exception) {
            if ($confirmationPath) {
                Storage::disk('public')->delete($confirmationPath);
            }

            throw $exception;
        }

        $this->approvalService->logActivity($ticket, $user, 'ticket_cancelled', 'Ticket Cancellation & Refund Recorded', ['role' => 'Admin-GMO', 'leg_id' => $leg->id, 'refund_status' => $validated['refund_status']]);

        return $cancellation;
    }

    /** @param array<string, mixed> $data */
    public function updateLegCancellationRefund(User $user, int $id, int $legId, array $data, ?UploadedFile $confirmationFile = null): AnnualTicketLegCancellation
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        abort_unless($user->hasRole('Admin-GMO'), 403, 'You are not allowed to update this refund.');
        abort_unless(in_array($ticket->status, AnnualTicketRepository::GMO_MANAGEABLE_STATUSES, true), 422, 'Refunds can only be updated after GMO processing.');

        $cancellation = $this->legCancellationRepository->findByRequestAndLeg($ticket->id, $legId);

        abort_unless($cancellation !== null, 422, 'No cancellation record exists for this travel leg.');

        $validated = Validator::make($data, ['reason' => ['required', 'string', 'max:2000'], 'refund_status' => ['required', 'in:Fully Refund,Partially Refunded,Pending Refund,No Refund'], 'refund_amount' => ['nullable', 'numeric', 'min:0'], 'non_refundable_amount' => ['nullable', 'numeric', 'min:0']])->validate();

        $originalAmount = (float) $cancellation->original_amount;
        $refundAmount = (float) ($validated['refund_amount'] ?? 0);
        $nonRefundableAmount = (float) ($validated['non_refundable_amount'] ?? 0);

        if ($validated['refund_status'] === 'Fully Refund') {
            $refundAmount = $originalAmount;
            $nonRefundableAmount = 0;
        } elseif ($validated['refund_status'] === 'No Refund') {
            $refundAmount = 0;
            $nonRefundableAmount = $originalAmount;
        } elseif ($validated['refund_status'] === 'Pending Refund') {
            $refundAmount = 0;
            $nonRefundableAmount = 0;
        }

        abort_if($refundAmount + $nonRefundableAmount > $originalAmount, 422, 'Refund and non-refundable amounts cannot exceed the original amount.');

        $oldPath = $cancellation->confirmation_file;
        $newPath = null;

        try {
            if ($confirmationFile) {
                $newPath = $confirmationFile->store('annual-tickets/cancellations', 'public');

                if ($newPath === false) {
                    throw new \RuntimeException('Failed to store the cancellation confirmation.');
                }
            }

            DB::transaction(function () use ($cancellation, $validated, $refundAmount, $nonRefundableAmount, $newPath, $user) {
                $cancellation->fill([
                    'reason' => $validated['reason'],
                    'refund_status' => $validated['refund_status'],
                    'refund_amount' => $refundAmount,
                    'non_refundable_amount' => $nonRefundableAmount,
                    'processed_by' => $user->id,
                    ...($newPath ? ['confirmation_file' => $newPath] : []),
                ])->save();
            });
        } catch (\Throwable $exception) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->approvalService->logActivity($ticket, $user, 'leg_refund_updated', 'Ticket Refund Updated', ['role' => 'Admin-GMO', 'leg_id' => $legId, 'refund_status' => $validated['refund_status']]);

        return $cancellation->fresh() ?? $cancellation;
    }

    /** @param array<string, mixed> $data */
    public function resendBookingEmail(User $user, int $id, array $data): AnnualTicketEmail
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        abort_unless($user->hasRole('Admin-GMO'), 403, 'You are not allowed to resend this email.');
        abort_unless(in_array($ticket->status, AnnualTicketRepository::GMO_MANAGEABLE_STATUSES, true), 422, 'The booking confirmation email can only be resent after GMO processing.');

        $validated = Validator::make($data, ['to' => ['required'], 'cc' => ['nullable'], 'subject' => ['required', 'string', 'max:255'], 'message' => ['required', 'string']])->validate();

        $normalizeRecipients = static function ($recipients): array {
            $values = is_array($recipients) ? $recipients : explode(',', (string) $recipients);

            return array_values(array_unique(array_filter(array_map('trim', $values), static fn ($emailAddress) => filter_var($emailAddress, FILTER_VALIDATE_EMAIL) !== false)));
        };

        $to = $normalizeRecipients($validated['to']);
        $cc = $normalizeRecipients($validated['cc'] ?? []);

        abort_if(! $to, 422, 'At least one valid recipient email is required.');

        $emailLog = $this->emailRepository->create(['annual_ticket_id' => $ticket->id, 'sent_by' => $user->id, 'to' => json_encode($to), 'cc' => $cc ? json_encode($cc) : null, 'subject' => $validated['subject'], 'message' => $validated['message'], 'status' => 'pending']);

        try {
            $documentPaths = $ticket->bookingDocuments->map(fn ($document) => ['path' => $document->file_path, 'name' => $document->original_name])->all();

            $mail = new AnnualTicketBookingCompletedMail($ticket, $documentPaths);

            $mail->subject($validated['subject']);
            $mail->with(['emailMessage' => $validated['message']]);

            $mailer = Mail::to($to);

            if ($cc) {
                $mailer->cc($cc);
            }

            $mailer->send($mail);

            $emailLog->update(['status' => 'sent', 'sent_at' => now(), 'error_message' => null]);

            $this->approvalService->logActivity($ticket, $user, 'booking_confirmation_email_resent', 'Booking Confirmation Email Resent', ['role' => 'Admin-GMO', 'documents' => $this->documentPayload($documentPaths)]);
        } catch (\Throwable $exception) {
            report($exception);

            $emailLog->update(['status' => 'failed', 'error_message' => $exception->getMessage(), 'sent_at' => null]);

            $this->approvalService->logActivity($ticket, $user, 'booking_confirmation_email_failed', 'Booking Confirmation Email Failed', ['role' => 'Admin-GMO']);

            throw $exception;
        }

        return $emailLog;
    }

    /**
     * @param  array<int, array<string, string|null>|string>  $documents
     * @return array<int, array<string, string|null>>
     */
    private function documentPayload(array $documents): array
    {
        return array_map(static function ($document) {
            $path = is_array($document) ? ($document['path'] ?? '') : $document;
            $name = is_array($document) ? ($document['name'] ?? null) : null;

            return ['name' => $name ?: basename($path), 'url' => Storage::disk('public')->url($path)];
        }, array_values(array_filter($documents)));
    }

    /**
     * @param  array<string, mixed>  $email
     * @param  array<int, array<string, string|null>|string>  $documentPaths
     */
    private function sendBookingEmail(AnnualTicket $ticket, User $user, array $email, array $documentPaths = []): void
    {
        $normalizeRecipients = static function ($recipients): array {
            $values = is_array($recipients) ? $recipients : explode(',', (string) $recipients);

            return array_values(array_unique(array_filter(array_map('trim', $values), static fn ($emailAddress) => filter_var($emailAddress, FILTER_VALIDATE_EMAIL) !== false)));
        };

        $to = $normalizeRecipients($email['to'] ?? []);
        $cc = $normalizeRecipients($email['cc'] ?? []);

        $emailLog = $this->emailRepository->create(['annual_ticket_id' => $ticket->id, 'sent_by' => $user->id, 'to' => json_encode($to), 'cc' => $cc ? json_encode($cc) : null, 'subject' => $email['subject'], 'message' => $email['message'], 'status' => 'pending']);

        try {
            $mail = new AnnualTicketBookingCompletedMail($ticket, $documentPaths);

            $mail->subject($email['subject']);
            $mail->with(['emailMessage' => $email['message']]);

            $mailer = Mail::to($to);

            if ($cc) {
                $mailer->cc($cc);
            }

            $mailer->send($mail);

            $emailLog->update(['status' => 'sent', 'sent_at' => now(), 'error_message' => null]);

            $this->approvalService->logActivity($ticket, $user, 'booking_confirmation_email_sent', 'Booking Confirmation Email Sent', ['role' => 'Admin-GMO', 'documents' => $this->documentPayload($documentPaths)]);
        } catch (\Throwable $exception) {
            report($exception);

            $emailLog->update(['status' => 'failed', 'error_message' => $exception->getMessage(), 'sent_at' => null]);

            $this->approvalService->logActivity($ticket, $user, 'booking_confirmation_email_failed', 'Booking Confirmation Email Failed', ['role' => 'Admin-GMO']);
        }
    }

    /** @return array<string, mixed> */
    public function quotaFor(User $user): array
    {
        $join = $user->employee?->date_of_join;

        if (! $join && $user->hasRole('Admin')) {
            $join = now()->startOfYear();
        }

        if (! $join) {
            return ['quota_year' => null, 'has_quota' => false, 'date_of_join' => null];
        }

        $today = now()->startOfDay();
        $todayMd = ((int) $today->format('n') * 100) + (int) $today->format('j');
        $joinMd = ((int) $join->format('n') * 100) + (int) $join->format('j');

        $quotaYear = $todayMd < $joinMd ? (int) $today->format('Y') - 1 : (int) $today->format('Y');

        $hasQuota = ! $this->repository->existsForEmployeeAndQuotaYear($user->id, $quotaYear);

        return ['quota_year' => $quotaYear, 'has_quota' => $hasQuota, 'date_of_join' => $join->format('Y-m-d')];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data, UploadedFile $evidence): AnnualTicket
    {
        abort_unless($user->hasRole('Admin') || (bool) ($user->employee?->annual_ticket_eligible ?? false), 403, 'You are not entitled to the Annual Ticket benefit.');

        $quota = $this->quotaFor($user);

        abort_unless($quota['has_quota'], 422, 'The annual ticket quota for this period has already been used.');
        abort_unless((int) $data['quota_year'] === $quota['quota_year'], 422, 'The selected quota year does not match your current annual ticket period.');

        $path = $evidence->store('annual-tickets/evidence', 'public');

        if ($path === false) {
            throw new \RuntimeException('Failed to store the evidence file.');
        }

        $ticket = $this->repository->create($user, $data, $path, is_array($data['travelers']) ? $data['travelers'] : []);

        $this->approvalService->initFlow($ticket);

        return $ticket;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function resubmit(User $user, int $id, array $data, ?UploadedFile $evidence): AnnualTicket
    {
        $ticket = $this->repository->findByIdForEmployee($user, $id);

        abort_unless($ticket->status === 'revision_required', 422, 'Only tickets that require revision can be resubmitted.');

        $path = null;

        if ($evidence) {
            $path = $evidence->store('annual-tickets/evidence', 'public');

            if ($path === false) {
                throw new \RuntimeException('Failed to store the evidence file.');
            }
        }

        $ticket = $this->repository->resubmit($ticket, $data, $path, is_array($data['travelers']) ? $data['travelers'] : []);

        $this->approvalService->initFlow($ticket);

        return $ticket;
    }

    public function check(User $user, int $id, ?string $note = null): AnnualTicket
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        $this->approvalService->check($ticket, $user, $note);

        return $ticket->refresh()->load('legs');
    }

    public function approve(User $user, int $id, ?string $note = null): AnnualTicket
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        $this->approvalService->approve($ticket, $user, $note);

        return $ticket->refresh()->load('legs');
    }

    public function revision(User $user, int $id, string $remark): AnnualTicket
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        $this->approvalService->revision($ticket, $user, $remark);

        return $ticket->refresh()->load('legs');
    }

    /** @param array<int, array<string, mixed>> $reschedules */
    public function updateSchedule(User $user, int $id, array $reschedules = []): AnnualTicket
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        abort_unless($user->hasRole('Admin-GMO'), 403, 'You are not allowed to update this Annual Ticket schedule.');

        $changed = DB::transaction(function () use ($ticket, $reschedules) {
            $changed = 0;

            foreach ($reschedules as $item) {
                $leg = $ticket->legs()->whereKey($item['leg_id'])->first();

                if (! $leg) {
                    continue;
                }

                $newDate = $item['reschedule_date'] ?? null;
                $originalDate = $leg->travel_date->format('Y-m-d');

                if (! $newDate || $newDate === $originalDate) {
                    if ($leg->reschedule_date) {
                        $leg->update(['reschedule_date' => null]);
                    }

                    continue;
                }

                $leg->update(['reschedule_date' => $newDate]);
                $changed++;
            }

            return $changed;
        });

        $this->approvalService->logActivity($ticket, $user, 'schedule_updated', 'Travel schedule updated by GMO', ['role' => 'Admin-GMO', 'reschedules' => $changed]);

        return $ticket->refresh()->load(['legs', 'employee.employee', 'fareReferences', 'fareReferenceAttachments', 'booking', 'bookingDocuments', 'legCancellations', 'emails']);
    }

    public function requestCancellation(User $user, int $id, string $reason): AnnualTicket
    {
        $ticket = $this->repository->findByIdForEmployee($user, $id);

        abort_unless(in_array($ticket->status, AnnualTicketRepository::CANCELLABLE_STATUSES, true), 422, 'The Annual Ticket cannot be cancelled at this stage.');

        DB::transaction(function () use ($ticket, $user, $reason) {
            $this->approvalService->initCancellationFlow($ticket);

            $this->approvalService->logActivity($ticket, $user, 'cancel_requested', 'Cancellation requested by employee', ['role' => $user->roles->first()?->name ?? 'Employee', 'note' => $reason]);
        });

        return $ticket->refresh()->load(['legs', 'employee.employee', 'fareReferences', 'fareReferenceAttachments', 'booking', 'bookingDocuments', 'legCancellations', 'emails']);
    }

    public function cancelFinalize(User $user, int $id, ?string $note = null): AnnualTicket
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        $this->approvalService->finalizeCancellation($ticket, $user, $note);

        return $ticket->refresh()->load(['legs', 'employee.employee', 'fareReferences', 'fareReferenceAttachments', 'booking', 'bookingDocuments', 'legCancellations', 'emails']);
    }

    public function cancelReject(User $user, int $id, ?string $remark = null): AnnualTicket
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        $this->approvalService->rejectCancellation($ticket, $user, $remark);

        return $ticket->refresh()->load(['legs', 'employee.employee', 'fareReferences', 'fareReferenceAttachments', 'booking', 'bookingDocuments', 'legCancellations', 'emails']);
    }

    /** @return DomPdf */
    public function pdf(int $id, User $user)
    {
        $ticket = $this->repository->findByIdFor($user, $id);

        $submittedLog = $this->activityLogRepository->submittedLogFor($ticket);

        $allApprovals = $this->approvalService->latestRoundApprovals($ticket);

        $isCancellationRow = fn ($approval) => $approval->flow_type === 'cancellation' || (is_null($approval->flow_type) && is_null($approval->authority_matrix_step_id) && ! is_null($approval->action_type));

        $approvals = $allApprovals->filter(fn ($approval) => ! $isCancellationRow($approval));

        $cancellationApprovals = $allApprovals->take(0);
        $cancellationRequestLog = null;
        $latestChainStart = null;

        if (str_starts_with($ticket->status, 'awaiting_cancellation_') || $ticket->status === 'cancelled') {
            $rows = $allApprovals->values();

            for ($i = $rows->count() - 1; $i >= 0; $i--) {
                if (! $isCancellationRow($rows[$i])) {
                    break;
                }

                $latestChainStart = $rows[$i]->sequence;
            }

            $cancellationApprovals = $latestChainStart === null ? $allApprovals->take(0) : $allApprovals->filter(fn ($approval) => $approval->sequence >= $latestChainStart && $isCancellationRow($approval) && $approval->action_type !== 'finalization');

            $cancellationRequestLog = $this->activityLogRepository->latestCancellationRequestFor($ticket);
        }

        $mapApproval = fn ($approval) => (object) ['sequence' => $approval->sequence, 'role' => $approval->role_name, 'name' => $approval->name, 'acted_at' => $approval->acted_at, 'status' => $approval->status, 'action_type' => $approval->action_type];

        $approvals = $approvals->map($mapApproval);
        $cancellationApprovals = $cancellationApprovals->map($mapApproval);

        if ($latestChainStart !== null && $cancellationRequestLog && $cancellationApprovals->isNotEmpty()) {
            $cancellationApprovals = $cancellationApprovals->prepend((object) ['sequence' => $latestChainStart - 1, 'role' => $cancellationRequestLog->causer?->roles->first()?->name ?? $cancellationRequestLog->properties->get('role', 'Employee'), 'name' => $cancellationRequestLog->causer?->name, 'acted_at' => $cancellationRequestLog->created_at, 'status' => 'submitted', 'action_type' => $cancellationRequestLog->properties?->get('action_type')]);
        }

        if ($submittedLog && $ticket->approvals()->doesntExist()) {
            $approvals->prepend((object) ['sequence' => 0, 'role' => $submittedLog->properties->get('role'), 'name' => $submittedLog->causer?->name, 'acted_at' => $submittedLog->created_at, 'status' => 'submitted', 'action_type' => $submittedLog->properties?->get('action_type')]);
        }

        return Pdf::loadView('annualticket::pdf.annual_ticket', ['ticket' => $ticket, 'approvals' => $approvals, 'cancellationApprovals' => $cancellationApprovals])->setPaper('a4');
    }

    /** @return array<int, array<string, mixed>> */
    public function historyById(int $id, User $user): array
    {
        return $this->history($this->repository->findByIdFor($user, $id));
    }

    /** @return array<int, array<string, mixed>> */
    public function history(AnnualTicket $ticket): array
    {
        $approvals = $ticket->approvals()->with('matrixStep.section', 'matrixStep.department')->get()->keyBy('sequence');
        [$section, $department, $division] = $this->requesterOrganization($ticket->employee_id);

        return $this->activityLogRepository->allForSubject($ticket)->map(function ($log) use ($approvals, $section, $department, $division) {
            $step = $approvals->get((int) $log->properties->get('sequence'))?->matrixStep;

            $role = $log->properties->get('role');
            if ((! $role || $role === 'Employee') && $log->event === 'cancel_requested') {
                $role = $log->causer?->roles->first()?->name ?? $role;
            }

            $isCancelRequest = $log->event === 'cancel_requested';

            return [
                'id' => $log->id,
                'event' => $log->event,
                'description' => $log->description,
                'round' => $log->properties->get('round', 1),
                'role' => $this->historyRoleLabel($role, $step?->section?->name ?? (filled($step?->area) ? $step->area : null) ?? $step?->department?->name, $section, $department, $division),
                'note' => $isCancelRequest ? null : $log->properties->get('note'),
                'remark' => $isCancelRequest ? ($log->properties->get('note') ?? $log->properties->get('remark')) : $log->properties->get('remark'),
                'evidence' => $log->properties->get('evidence'),
                'documents' => $log->properties->get('documents', []),
                'flow' => $log->properties->get('flow'),
                'causer' => $log->causer?->name,
                'created_at' => $log->created_at,
            ];
        })->values()->all();
    }

    /** @return array{0: Section|null, 1: Department|null, 2: MasterDivision|null} */
    private function requesterOrganization(int $employeeId): array
    {
        $section = $this->sectionRepository->findHeadSectionWithDepartment($employeeId);
        $department = $section?->department ?? $this->departmentRepository->findByHead($employeeId) ?? $this->departmentRepository->findByAdmin($employeeId);
        $division = $department ? $this->divisionRepository->find($department->division_head_id) : null;

        return [$section, $department, $division];
    }

    private function historyRoleLabel(?string $role, ?string $unit, ?Section $section, ?Department $department, ?MasterDivision $division): string
    {
        $display = $role ? str_replace(' ', '.', $role) : '-';

        $organization = $unit ?? match (trim((string) $role)) {
            'Sect Head' => $section?->name,
            'Dept Head' => $department?->name,
            'Div Head' => $division?->division_name,
            default => null,
        };

        return $organization ? "{$organization} ({$display})" : $display;
    }
}
