<?php

declare(strict_types=1);

namespace Modules\MasterManagement\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\MasterManagement\Models\MasterEmployee;
use Modules\UserManagement\Models\User;

interface MasterEmployeeRepositoryInterface
{
    /** @return Collection<int, User> */
    public function getEmployeesWithRoles(): Collection;

    /** @param array<string, mixed> $data */
    public function create(array $data): MasterEmployee;

    /** @param array<string, mixed> $data */
    public function update(MasterEmployee $masterEmployee, array $data): MasterEmployee;

    public function delete(MasterEmployee $masterEmployee): bool;

    public function findByUserId(int $userId): ?MasterEmployee;

    public function gradeByUserId(int $userId): ?int;
}
