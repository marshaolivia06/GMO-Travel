<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class RoleRepository implements RoleRepositoryInterface
{
    private const GUARD = 'web';

    private const FACES = 5;

    /**
     * @return Collection<int, Role>
     */
    public function allWithUserCounts(): Collection
    {
        $roles = Role::query()
            ->with(['permissions', 'creator', 'updater', 'deleter'])
            ->orderBy('name')
            ->get();

        $counts = $this->holdersByRole();
        $faces = $this->facesByRole();

        return $roles->each(function (Role $role) use ($counts, $faces): void {
            $role->setAttribute('users_count', (int) ($counts[$role->getKey()] ?? 0));
            $role->setAttribute('holders', $faces[$role->getKey()] ?? []);
        });
    }

    /**
     * @return array<int, list<array{id: int, name: string, username: string|null}>>
     */
    private function facesByRole(): array
    {
        $rows = DB::table('model_has_roles as held')
            ->join('users', 'users.id', '=', 'held.model_id')
            ->where('users.is_active', true)
            ->whereNull('users.deleted_at')
            ->orderBy('users.name')
            ->get(['held.role_id', 'users.id', 'users.name', 'users.username']);

        $faces = [];

        foreach ($rows as $row) {
            if (count($faces[(int) $row->role_id] ?? []) < self::FACES) {
                $faces[(int) $row->role_id][] = ['id' => (int) $row->id, 'name' => (string) $row->name, 'username' => $row->username];
            }
        }

        return $faces;
    }

    public function findByName(string $name): ?Role
    {
        return Role::query()->where('name', $name)->where('guard_name', self::GUARD)->first();
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function create(string $name, array $permissions): Role
    {
        $role = Role::query()->create(['name' => $name, 'guard_name' => self::GUARD]);

        $role->syncPermissions($permissions);

        return $role->load('permissions');
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function update(Role $role, string $name, array $permissions): Role
    {
        $role->name = $name;
        $role->save();

        $role->syncPermissions($permissions);

        return $role->load('permissions');
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }

    public function countUsers(Role $role): int
    {
        return (int) ($this->holdersByRole()[$role->getKey()] ?? 0);
    }

    /**
     * @return array<int, int>
     */
    private function holdersByRole(): array
    {
        return DB::table('model_has_roles')
            ->select('role_id', DB::raw('count(distinct model_id) as holders'))
            ->groupBy('role_id')
            ->pluck('holders', 'role_id')
            ->map(static fn (mixed $holders): int => (int) $holders)
            ->all();
    }
}
