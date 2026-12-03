<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->withHeader('Origin', $this->statefulOrigin());
    }

    public function test_it_signs_a_local_account_in_with_its_password(): void
    {
        $user = User::factory()->create(['username' => 'local.admin', 'password' => 'Str0ng-Passw0rd!']);

        $this->postJson('/api/v1/auth/login', ['identifier' => 'LOCAL.ADMIN', 'password' => 'Str0ng-Passw0rd!'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.username', 'local.admin');

        $this->assertAuthenticatedAs($user);
    }

    public function test_it_rejects_a_wrong_password_without_saying_which_part_was_wrong(): void
    {
        User::factory()->create(['username' => 'local.admin', 'password' => 'Str0ng-Passw0rd!']);

        $this->postJson('/api/v1/auth/login', ['identifier' => 'local.admin', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('identifier');

        $this->assertGuest();
    }

    public function test_it_refuses_a_deactivated_account(): void
    {
        User::factory()->deactivated()->create(['username' => 'gone', 'password' => 'Str0ng-Passw0rd!']);

        $this->postJson('/api/v1/auth/login', ['identifier' => 'gone', 'password' => 'Str0ng-Passw0rd!'])
            ->assertForbidden()
            ->assertJsonPath('data.status', AccountStatus::Deactivated->value);
    }

    public function test_it_returns_the_signed_in_account_and_signs_it_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->getKey());

        $this->actingAs($user)->postJson('/api/v1/auth/logout')->assertOk();

        $this->app->make('auth')->forgetGuards();
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }
}
