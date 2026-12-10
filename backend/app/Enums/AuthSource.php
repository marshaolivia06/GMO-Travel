<?php

declare(strict_types=1);

namespace App\Enums;

enum AuthSource: string
{
    case Ldap = 'ldap';
    case Local = 'local';

    public function isDirectoryBacked(): bool
    {
        return $this === self::Ldap;
    }

    public function label(): string
    {
        return match ($this) {
            self::Ldap => 'Active Directory',
            self::Local => 'Local account',
        };
    }
}
