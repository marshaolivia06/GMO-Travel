<?php

declare(strict_types=1);

namespace Modules\MasterManagement\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\MasterManagement\Models\MasterEmployee;
use Modules\UserManagement\Models\User;

class MasterEmployeeRepository implements MasterEmployeeRepositoryInterface
{
    /** @return Collection<int, User> */
    public function getEmployeesWithRoles(): Collection
    {
        return User::query()
            ->with(['employee', 'roles:id,name'])
            ->where('status', 1)
            ->whereDoesntHave('roles', fn ($query) => $query->whereIn('name', ['admin', 'super-admin']))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): MasterEmployee
    {
        return MasterEmployee::create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(MasterEmployee $masterEmployee, array $data): MasterEmployee
    {
        $masterEmployee->update($data);

        return $masterEmployee;
    }

    public function delete(MasterEmployee $masterEmployee): bool
    {
        return $masterEmployee->delete();
    }

    public function findByUserId(int $userId): ?MasterEmployee
    {
        return MasterEmployee::where('user_id', $userId)->first();
    }

    public function gradeByUserId(int $userId): ?int
    {
        $grade = MasterEmployee::where('user_id', $userId)->value('grade');

        return $grade === null ? null : (int) $grade;
    }
}
