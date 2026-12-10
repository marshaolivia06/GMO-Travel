<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Role;
use Modules\UserManagement\Models\User;

final class RolePolicy
{
    public function update(User $administrator, Role $role): bool
    {
        return $administrator->can(PermissionName::RolesManage->value);
    }

    public function delete(User $administrator, Role $role): bool
    {
        return $administrator->can(PermissionName::RolesManage->value)
            && ! $administrator->hasRole($role->name);
    }
}
