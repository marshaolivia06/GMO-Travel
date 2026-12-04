<?php

declare(strict_types=1);

namespace App\Enums;

enum PermissionName: string
{
    case RolesView = 'roles.view';
    case RolesManage = 'roles.manage';

    public function label(): string
    {
        return match ($this) {
            self::RolesView => 'See roles and what they may do',
            self::RolesManage => 'Create, rename and delete roles',
        };
    }

    public function group(): PermissionGroup
    {
        return match ($this) {
            self::RolesView, self::RolesManage => PermissionGroup::Roles,
        };
    }
}
