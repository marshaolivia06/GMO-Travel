<?php

declare(strict_types=1);

namespace Modules\Identity\Repositories;

use App\Models\User;

interface UserRepositoryInterface
{
    public function findByIdentifier(string $identifier): ?User;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): User;

    public function assignRole(User $user, string $role): void;
}
