<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Feature;

use App\Enums\AuthSource;
use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Identity\Directory\DirectoryInterface;
use Modules\Identity\Tests\Doubles\FakeDirectory;
use Tests\TestCase;

final class DirectoryLoginTest extends TestCase
{
    use RefreshDatabase;

    private FakeDirectory $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->directory = new FakeDirectory;
        $this->app->instance(DirectoryInterface::class, $this->directory);
        $this->withHeader('Origin', $this->statefulOrigin());
    }

    public function test_it_creates_the_account_on_the_first_directory_sign_in(): void
    {
        $this->directory->add(FakeDirectory::person('jdoe'), 'directory-secret');

        $this->postJson('/api/v1/auth/login', ['identifier' => 'jdoe@example.com', 'password' => 'directory-secret'])
            ->assertOk()
            ->assertJsonPath('data.user.auth_source', AuthSource::Ldap->value)
            ->assertJsonPath('data.user.roles', [RoleName::Member->value]);

        $user = User::query()->where('username', 'jdoe')->firstOrFail();
        $this->assertNull($user->password);
        $this->assertSame('Example Department', $user->directory_department);
    }

    public function test_it_refreshes_the_profile_of_a_known_directory_account(): void
    {
        User::factory()->fromDirectory()->create(['username' => 'jdoe', 'title' => 'Old title']);
        $this->directory->add(FakeDirectory::person('jdoe'), 'directory-secret');

        $this->postJson('/api/v1/auth/login', ['identifier' => 'jdoe', 'password' => 'directory-secret'])->assertOk();

        $this->assertSame('Engineer', User::query()->where('username', 'jdoe')->value('title'));
    }

    public function test_it_refuses_an_account_disabled_in_the_directory(): void
    {
        $this->directory->add(FakeDirectory::person('jdoe', enabled: false), 'directory-secret');

        $this->postJson('/api/v1/auth/login', ['identifier' => 'jdoe', 'password' => 'directory-secret'])->assertForbidden();

        $this->assertDatabaseMissing('users', ['username' => 'jdoe']);
    }

    public function test_it_rejects_a_wrong_directory_password(): void
    {
        $this->directory->add(FakeDirectory::person('jdoe'), 'directory-secret');

        $this->postJson('/api/v1/auth/login', ['identifier' => 'jdoe', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('identifier');
    }
}
