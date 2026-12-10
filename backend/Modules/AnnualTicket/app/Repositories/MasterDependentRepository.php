<?php

namespace Modules\AnnualTicket\Repositories;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\AnnualTicket\Models\MasterDependent;

/**
 * @phpstan-type DependentRow array{id: int, name: string, relationship: string, dob: string}
 * @phpstan-type EmployeeDependentsRow array{id: int, name: string, dependents: Collection<int, DependentRow>}
 */
class MasterDependentRepository
{
    /** @return Collection<int, EmployeeDependentsRow> */
    public function groupedByEmployee()
    {
        $dependents = MasterDependent::with('employee:id,name')->orderBy('employee_id')->get();

        $rows = [];

        foreach ($dependents->groupBy('employee_id') as $group) {
            $first = $group->first();

            $rows[] = [
                'id' => (int) $first->employee_id,
                'name' => (string) $first->employee->name,
                'dependents' => $group->map(fn (MasterDependent $dependent) => [
                    'id' => (int) $dependent->id,
                    'name' => (string) $dependent->name,
                    'relationship' => (string) $dependent->relationship,
                    'dob' => $dependent->date_of_birth->format('Y-m-d'),
                ])->values(),
            ];
        }

        return collect($rows);
    }

    /** @param array<int, array<string, mixed>> $dependents */
    public function createForEmployee(int $employeeId, array $dependents): void
    {
        DB::transaction(function () use ($employeeId, $dependents) {
            foreach ($dependents as $dependent) {
                MasterDependent::create(['employee_id' => $employeeId, 'name' => $dependent['name'], 'relationship' => $dependent['relationship'], 'date_of_birth' => $dependent['dob']]);
            }
        });
    }

    /** @return Collection<int, User> */
    public function availableEmployees()
    {
        return User::whereNotIn('id', MasterDependent::select('employee_id'))->orderBy('name')->get(['id', 'name']);
    }

    /** @param array<int, array<string, mixed>> $dependents */
    public function syncForEmployee(int $employeeId, array $dependents): void
    {
        DB::transaction(function () use ($employeeId, $dependents) {
            $keptIds = collect($dependents)->pluck('id')->filter()->all();
            MasterDependent::where('employee_id', $employeeId)->whereNotIn('id', $keptIds)->delete();

            foreach ($dependents as $dependent) {
                $data = ['name' => $dependent['name'], 'relationship' => $dependent['relationship'], 'date_of_birth' => $dependent['dob']];

                if (! empty($dependent['id'])) {
                    MasterDependent::where('employee_id', $employeeId)->where('id', $dependent['id'])->update($data);
                } else {
                    MasterDependent::create(['employee_id' => $employeeId] + $data);
                }
            }
        });
    }

    public function deleteForEmployee(int $employeeId): void
    {
        MasterDependent::where('employee_id', $employeeId)->delete();
    }

    /** @return Collection<int, MasterDependent> */
    public function forEmployee(int $employeeId)
    {
        return MasterDependent::where('employee_id', $employeeId)->orderBy('id')->get();
    }
}
