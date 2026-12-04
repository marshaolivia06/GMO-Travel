<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;

interface UserAccountRepositoryInterface
{
    public function findByUsername(string $username): ?User;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User;

    public function giveRole(User $user, string $role): void;

    public function roleExists(string $role): bool;

    /**
     * @return list<string>
     */
    public function roleNames(): array;
}
