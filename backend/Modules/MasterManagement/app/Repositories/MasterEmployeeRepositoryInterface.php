<?php

declare(strict_types=1);

namespace Modules\MasterManagement\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\MasterManagement\Models\MasterEmployee;
use Modules\UserManagement\Models\User;

interface MasterEmployeeRepositoryInterface
{
    public function getEmployeesWithRoles(): Collection;

    public function create(array $data): MasterEmployee;

    public function update(MasterEmployee $masterEmployee, array $data): MasterEmployee;

    public function delete(MasterEmployee $masterEmployee): bool;

    public function findUserEmployee(int $userId): ?MasterEmployee;
}
