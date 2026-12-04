<?php

declare(strict_types=1);

namespace Modules\Identity\Services;

use App\Enums\AccountStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Identity\Directory\DirectoryInterface;
use Modules\Identity\Directory\DirectoryUser;
use Modules\Identity\Directory\Exceptions\DirectoryUnreachable;
use Modules\Identity\Exceptions\AccountNotUsable;
use Modules\Identity\Repositories\UserRepositoryInterface;

final class LoginService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly DirectoryInterface $directory,
        private readonly DirectoryProfileSync $sync,
        private readonly LoginThrottle $throttle,
    ) {}

    public function attempt(Request $request, string $identifier, string $password): LoginOutcome
    {
        $this->throttle->ensureIsNotRateLimited($request, $identifier);

        try {
            $outcome = $this->verify($identifier, $password);
        } catch (ValidationException $failure) {
            $this->throttle->hit($request, $identifier);

            throw $failure;
        }

        $this->throttle->clear($request, $identifier);
        $this->guardStatus($outcome->user);

        return $outcome;
    }

    private function verify(string $identifier, string $password): LoginOutcome
    {
        $user = $this->users->findByIdentifier($identifier);

        if ($user === null) {
            return LoginOutcome::directory($this->sync->enrol($this->proveWithDirectory($identifier, $password)));
        }

        if (! $user->isDirectoryBacked()) {
            return LoginOutcome::local($this->verifyLocally($user, $password));
        }

        return LoginOutcome::directory($this->sync->apply($user, $this->proveWithDirectory($user->username, $password)));
    }

    private function proveWithDirectory(string $identifier, string $password): DirectoryUser
    {
        if (! $this->directory->isEnabled()) {
            throw $this->invalidCredentials();
        }

        try {
            $entry = $this->directory->findByIdentifier($identifier);

            if (! $entry instanceof DirectoryUser || ! $this->directory->attempt($entry, $password)) {
                throw $this->invalidCredentials();
            }
        } catch (DirectoryUnreachable) {
            throw $this->invalidCredentials();
        }

        if (! $entry->isEnabled) {
            throw AccountNotUsable::because(AccountStatus::Deactivated);
        }

        return $entry;
    }

    private function verifyLocally(User $user, string $password): User
    {
        if ($user->password === null || ! Hash::check($password, $user->password)) {
            throw $this->invalidCredentials();
        }

        return $user;
    }

    private function guardStatus(User $user): void
    {
        $status = $user->status();

        if (! $status->allowsSignIn()) {
            throw AccountNotUsable::because($status);
        }
    }

    private function invalidCredentials(): ValidationException
    {
        return ValidationException::withMessages([
            'identifier' => [trans('auth.failed')],
        ]);
    }
}
