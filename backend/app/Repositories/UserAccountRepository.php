<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Role;
use App\Models\User;

final class UserAccountRepository implements UserAccountRepositoryInterface
{
    public function findByUsername(string $username): ?User
    {
        return User::query()
            ->whereRaw('lower(username) = ?', [mb_strtolower(trim($username))])
            ->first();
    }

    public function create(array $attributes): User
    {
        return User::query()->create($attributes);
    }

    public function giveRole(User $user, string $role): void
    {
        $user->assignRole($role);
    }

    public function roleExists(string $role): bool
    {
        return Role::query()->where('name', $role)->where('guard_name', 'web')->exists();
    }

    public function roleNames(): array
    {
        return array_values(array_map('strval', Role::query()->orderBy('name')->pluck('name')->all()));
    }
}
