<?php

declare(strict_types=1);

namespace App\Enums;

enum PermissionGroup: string
{
    case Roles = 'roles';

    public function label(): string
    {
        return match ($this) {
            self::Roles => 'Roles and permissions',
        };
    }

    public function route(): string
    {
        return match ($this) {
            self::Roles => '/admin/roles',
        };
    }
}
