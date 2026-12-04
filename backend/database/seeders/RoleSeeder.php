<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

final class RoleSeeder extends Seeder
{
    private const GUARD = 'web';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionName::cases() as $permission) {
            Permission::findOrCreate($permission->value, self::GUARD);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (RoleName::cases() as $roleName) {
            $exists = Role::withTrashed()
                ->where('name', $roleName->value)
                ->where('guard_name', self::GUARD)
                ->exists();

            if ($exists) {
                continue;
            }

            Role::create(['name' => $roleName->value, 'guard_name' => self::GUARD])->givePermissionTo(array_map(
                static fn (PermissionName $permission): string => $permission->value,
                $roleName->permissions(),
            ));
        }
    }
}
