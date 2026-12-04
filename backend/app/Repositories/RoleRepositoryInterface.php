<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

interface RoleRepositoryInterface
{
    /**
     * @return Collection<int, Role>
     */
    public function allWithUserCounts(): Collection;

    public function findByName(string $name): ?Role;

    /**
     * @param  array<int, string>  $permissions
     */
    public function create(string $name, array $permissions): Role;

    /**
     * @param  array<int, string>  $permissions
     */
    public function update(Role $role, string $name, array $permissions): Role;

    public function delete(Role $role): void;

    public function countUsers(Role $role): int;
}
