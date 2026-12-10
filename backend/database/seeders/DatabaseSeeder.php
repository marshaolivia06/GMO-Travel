<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\UserManagement\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $superAdminRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $crud = ['view', 'create', 'update', 'delete'];
        $modules = [
            'user-management' => $crud,
            'master-management' => $crud,
            'master-employee' => $crud,
            'master-dependent' => $crud,
            'master-rate' => $crud,
            'master-region' => $crud,
            'master-other-limit' => $crud,
            'master-sk-rules' => $crud,
            'authority-matrix' => $crud,
            'travel-order' => [...$crud, 'approve'],
            'travel-expense-report' => [...$crud, 'approve'],
            'annual-ticket' => ['view', 'create', 'approve'],
            'external-form-request' => ['view', 'create', 'approve'],
        ];

        $permissions = collect($modules)->flatMap(fn (array $actions, string $module) => collect($actions)
            ->map(fn (string $action) => Permission::firstOrCreate(
                ['name' => "{$module}.{$action}", 'guard_name' => 'web'],
                ['module' => $module],
            )));

        // Deploy seeder hanya boleh MENAMBAH permission yang belum ada - jangan sync/detach
        // agar permission yang diberikan manual (di luar daftar ini) tidak ikut tercabut saat deploy
        $superAdminRole->givePermissionTo($permissions);
        $superAdmin = User::firstOrCreate(
            [
                'email' => 'admin@gmail.com',
            ],
            [
                'name' => 'Super Admin',
                'password' => 'eco12345',
            ]
        );

        $superAdmin->assignRole($superAdminRole);
    }
}
