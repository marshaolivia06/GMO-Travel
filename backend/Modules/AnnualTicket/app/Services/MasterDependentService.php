<?php

namespace Modules\AnnualTicket\Services;

use Illuminate\Support\Collection;
use Modules\AnnualTicket\Repositories\MasterDependentRepository;
use Modules\UserManagement\Models\User;

/**
 * @phpstan-import-type EmployeeDependentsRow from MasterDependentRepository
 */
class MasterDependentService
{
    private const MAX_ELIGIBLE_AGE = 23;

    public function __construct(private MasterDependentRepository $repository) {}

    /** @return Collection<int, EmployeeDependentsRow> */
    public function listGrouped()
    {
        return $this->repository->groupedByEmployee();
    }

    /** @return array<string, mixed> */
    public function travelersFor(User $user): array
    {
        $user->load('employee');

        $dependents = $this->repository->forEmployee($user->id)->map(function ($dependent) {
            // Umur eligibility dihitung dari TANGGAL PENGAJUAN (hari ini) dikurangi tanggal lahir - bukan tanggal keberangkatan
            $age = (int) $dependent->date_of_birth->diffInYears(now());

            return ['id' => $dependent->id, 'name' => $dependent->name, 'relationship' => $dependent->relationship, 'dob' => $dependent->date_of_birth->format('Y-m-d'), 'age' => $age, 'eligible' => $dependent->relationship === 'Spouse' || $age < self::MAX_ELIGIBLE_AGE];
        });

        return ['employee' => ['id' => $user->id, 'name' => $user->name], 'point_of_hire' => $user->employee?->point_of_hire, 'office_location' => $user->employee?->office_location, 'dependents' => $dependents->values()];
    }

    /** @param array<string, mixed> $data */
    public function createForEmployee(array $data): void
    {
        $this->repository->createForEmployee($data['employee_id'], $data['dependents']);
    }

    /** @return Collection<int, \App\Models\User> */
    public function availableEmployees()
    {
        return $this->repository->availableEmployees();
    }

    /** @param array<int, array<string, mixed>> $dependents */
    public function syncForEmployee(int $employeeId, array $dependents): void
    {
        $this->repository->syncForEmployee($employeeId, $dependents);
    }

    public function deleteForEmployee(int $employeeId): void
    {
        $this->repository->deleteForEmployee($employeeId);
    }
}
