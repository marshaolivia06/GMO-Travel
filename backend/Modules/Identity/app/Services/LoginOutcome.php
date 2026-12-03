<?php

declare(strict_types=1);

namespace Modules\Identity\Services;

use App\Models\User;

final readonly class LoginOutcome
{
    public function __construct(
        public User $user,
        public LoginCredential $credential,
    ) {}

    public static function local(User $user): self
    {
        return new self($user, LoginCredential::Local);
    }

    public static function directory(User $user): self
    {
        return new self($user, LoginCredential::Directory);
    }
}
