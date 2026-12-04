<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Unit;

use App\Enums\AuthSource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Mockery;
use Mockery\MockInterface;
use Modules\Identity\Directory\DirectoryInterface;
use Modules\Identity\Repositories\UserRepositoryInterface;
use Modules\Identity\Services\DirectoryProfileSync;
use Modules\Identity\Services\LoginCredential;
use Modules\Identity\Services\LoginService;
use Modules\Identity\Services\LoginThrottle;
use Tests\TestCase;

final class LoginServiceTest extends TestCase
{
    private UserRepositoryInterface&MockInterface $users;

    private DirectoryInterface&MockInterface $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->users = Mockery::mock(UserRepositoryInterface::class);
        $this->directory = Mockery::mock(DirectoryInterface::class);
    }

    private function service(): LoginService
    {
        return new LoginService($this->users, $this->directory, new DirectoryProfileSync($this->users), new LoginThrottle);
    }

    public function test_it_verifies_a_local_account_against_its_hash(): void
    {
        $user = new User(['username' => 'local.admin', 'password' => 'Str0ng-Passw0rd!', 'auth_source' => AuthSource::Local, 'is_active' => true]);
        $this->users->shouldReceive('findByIdentifier')->once()->with('local.admin')->andReturn($user);

        $outcome = $this->service()->attempt(Request::create('/'), 'local.admin', 'Str0ng-Passw0rd!');

        $this->assertSame(LoginCredential::Local, $outcome->credential);
        $this->assertSame($user, $outcome->user);
    }

    public function test_it_rejects_an_unknown_identifier_when_the_directory_is_off(): void
    {
        $this->users->shouldReceive('findByIdentifier')->once()->andReturnNull();
        $this->directory->shouldReceive('isEnabled')->once()->andReturnFalse();
        $this->directory->shouldNotReceive('findByIdentifier');

        $this->expectException(ValidationException::class);

        $this->service()->attempt(Request::create('/'), 'nobody', 'whatever');
    }
}
