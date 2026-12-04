<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RoleBootstrapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->withHeader('Origin', $this->statefulOrigin());
    }

    public function test_it_grants_admin_to_a_listed_username_on_sign_in(): void
    {
        config(['governance.bootstrap_admins' => ['first.admin']]);
        $user = User::factory()->create(['username' => 'first.admin', 'password' => 'Str0ng-Passw0rd!']);

        $this->postJson('/api/v1/auth/login', ['identifier' => 'first.admin', 'password' => 'Str0ng-Passw0rd!'])->assertOk();

        $this->assertTrue($user->refresh()->hasRole(RoleName::Admin->value));
    }

    public function test_it_leaves_an_unlisted_username_without_admin(): void
    {
        $user = User::factory()->create(['username' => 'someone', 'password' => 'Str0ng-Passw0rd!']);

        $this->postJson('/api/v1/auth/login', ['identifier' => 'someone', 'password' => 'Str0ng-Passw0rd!'])->assertOk();

        $this->assertFalse($user->refresh()->hasRole(RoleName::Admin->value));
    }
}
