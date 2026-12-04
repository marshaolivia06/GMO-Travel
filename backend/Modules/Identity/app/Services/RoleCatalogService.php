<?php

declare(strict_types=1);

namespace Modules\Identity\Services;

use App\Enums\PermissionName;
use App\Models\Role;
use App\Repositories\RoleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Modules\Identity\Exceptions\RoleStillInUse;

final class RoleCatalogService
{
    public function __construct(private readonly RoleRepositoryInterface $roles) {}

    /**
     * @return Collection<int, Role>
     */
    public function all(): Collection
    {
        return $this->roles->allWithUserCounts();
    }

    /**
     * @return list<array{key: string, label: string, route: string, permissions: list<array{name: string, label: string}>}>
     */
    public function catalogue(): array
    {
        $groups = [];

        foreach (PermissionName::cases() as $permission) {
            $group = $permission->group();
            $groups[$group->value] ??= ['key' => $group->value, 'label' => $group->label(), 'route' => $group->route(), 'permissions' => []];
            $groups[$group->value]['permissions'][] = ['name' => $permission->value, 'label' => $permission->label()];
        }

        return array_values($groups);
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function create(string $name, array $permissions): Role
    {
        return $this->roles->create($name, $this->known($permissions));
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function update(Role $role, string $name, array $permissions): Role
    {
        return $this->roles->update($role, $name, $this->known($permissions));
    }

    public function delete(Role $role): void
    {
        $holders = $this->roles->countUsers($role);

        if ($holders > 0) {
            throw RoleStillInUse::heldBy($holders);
        }

        if ($this->isTheOnlyAdministrator($role)) {
            throw RoleStillInUse::lastAdminRole();
        }

        $this->roles->delete($role);
    }

    private function isTheOnlyAdministrator(Role $role): bool
    {
        if (! $role->hasPermissionTo(PermissionName::RolesManage->value)) {
            return false;
        }

        return $this->all()
            ->filter(fn (Role $other): bool => $other->getKey() !== $role->getKey()
                && $other->permissions->contains('name', PermissionName::RolesManage->value))
            ->isEmpty();
    }

    /**
     * @param  array<int, string>  $permissions
     * @return array<int, string>
     */
    private function known(array $permissions): array
    {
        $catalogue = array_column(PermissionName::cases(), 'value');

        return array_values(array_intersect($permissions, $catalogue));
    }
}
