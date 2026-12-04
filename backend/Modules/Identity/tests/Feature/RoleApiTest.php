<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Feature;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RoleApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function holding(RoleName $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }

    public function test_it_lists_roles_with_the_permission_catalogue(): void
    {
        $this->actingAs($this->holding(RoleName::Member))->getJson('/api/v1/admin/roles')
            ->assertOk()
            ->assertJsonCount(2, 'data.roles')
            ->assertJsonPath('data.catalogue.0.permissions.0.name', PermissionName::RolesView->value);
    }

    public function test_it_lets_a_role_manager_create_a_role(): void
    {
        $this->actingAs($this->holding(RoleName::Admin))
            ->postJson('/api/v1/admin/roles', ['name' => 'auditor', 'permissions' => [PermissionName::RolesView->value]])
            ->assertCreated()
            ->assertJsonPath('data.role.permissions', [PermissionName::RolesView->value]);

        $this->assertDatabaseHas('roles', ['name' => 'auditor']);
    }

    public function test_it_refuses_a_role_change_without_the_permission(): void
    {
        $member = $this->holding(RoleName::Member);
        $role = Role::query()->where('name', RoleName::Admin->value)->firstOrFail();

        $this->actingAs($member)->postJson('/api/v1/admin/roles', ['name' => 'x', 'permissions' => []])->assertForbidden();
        $this->actingAs($member)->putJson("/api/v1/admin/roles/{$role->getKey()}", ['name' => 'x', 'permissions' => []])->assertForbidden();
        $this->actingAs($member)->deleteJson("/api/v1/admin/roles/{$role->getKey()}")->assertForbidden();
    }

    public function test_it_renames_a_role_and_replaces_its_permissions(): void
    {
        $role = Role::query()->create(['name' => 'auditor', 'guard_name' => 'web']);

        $this->actingAs($this->holding(RoleName::Admin))
            ->putJson("/api/v1/admin/roles/{$role->getKey()}", ['name' => 'reviewer', 'permissions' => [PermissionName::RolesView->value]])
            ->assertOk()
            ->assertJsonPath('data.role.name', 'reviewer');
    }

    public function test_it_keeps_a_role_somebody_still_holds(): void
    {
        $this->holding(RoleName::Member);
        $member = Role::query()->where('name', RoleName::Member->value)->firstOrFail();

        $this->actingAs($this->holding(RoleName::Admin))
            ->deleteJson("/api/v1/admin/roles/{$member->getKey()}")
            ->assertConflict();

        $this->assertNotSoftDeleted('roles', ['id' => $member->getKey()]);
    }

    public function test_it_soft_deletes_an_unused_role(): void
    {
        $role = Role::query()->create(['name' => 'auditor', 'guard_name' => 'web']);

        $this->actingAs($this->holding(RoleName::Admin))
            ->deleteJson("/api/v1/admin/roles/{$role->getKey()}")
            ->assertOk();

        $this->assertSoftDeleted('roles', ['id' => $role->getKey()]);
    }
}
