<?php

declare(strict_types=1);

namespace Modules\MasterManagement\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\MasterManagement\Models\MasterEmployee;
use Modules\UserManagement\Models\User;

class MasterEmployeeRepository implements MasterEmployeeRepositoryInterface
{
    public function getEmployeesWithRoles(): Collection
    {
        return User::query()
            ->with(['employee', 'roles:id,name'])
            ->where('status', 1)
            ->whereDoesntHave('roles', fn ($query) => $query->whereIn('name', ['admin', 'super-admin']))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function create(array $data): MasterEmployee
    {
        return MasterEmployee::create($data);
    }

    public function update(MasterEmployee $masterEmployee, array $data): MasterEmployee
    {
        $masterEmployee->update($data);

        return $masterEmployee;
    }

    public function delete(MasterEmployee $masterEmployee): bool
    {
        return $masterEmployee->delete();
    }

    public function findUserEmployee(int $userId): ?MasterEmployee
    {
        return MasterEmployee::query()->where('user_id', $userId)->first();
    }
}
