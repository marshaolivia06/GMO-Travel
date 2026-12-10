<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountStatus: string
{
    case Active = 'active';
    case Deactivated = 'deactivated';

    public function allowsSignIn(): bool
    {
        return $this === self::Active;
    }

    public function message(): string
    {
        return match ($this) {
            self::Deactivated => 'This account is deactivated. Contact the application administrator to have it reinstated.',
            self::Active => 'This account can sign in.',
        };
    }
}
