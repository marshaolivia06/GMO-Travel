<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\AuthSource;
use App\Enums\RoleName;
use App\Helpers\AuditLog;
use App\Repositories\UserAccountRepositoryInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

final class CreateLocalUser extends Command
{
    protected $signature = 'user:create-local {username} {email} {name} {--role=member}';

    protected $description = 'Create an account that signs in with a local password instead of Active Directory';

    public function handle(UserAccountRepositoryInterface $users): int
    {
        $input = $this->collectInput();
        $validator = Validator::make($input, [
            'username' => ['required', 'string', 'max:64', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', Password::defaults()],
            'role' => ['required', 'in:'.implode(',', array_column(RoleName::cases(), 'value'))],
        ]);

        if ($validator->fails()) {
            array_map(fn (string $message) => $this->error($message), $validator->errors()->all());

            return self::FAILURE;
        }

        $this->create($users, $input);

        return self::SUCCESS;
    }

    /**
     * @return array{username: string, email: string, name: string, password: string, role: string}
     */
    private function collectInput(): array
    {
        return [
            'username' => mb_strtolower($this->text($this->argument('username'))),
            'email' => mb_strtolower($this->text($this->argument('email'))),
            'name' => $this->text($this->argument('name')),
            'password' => $this->secretText(),
            'role' => $this->text($this->option('role')),
        ];
    }

    /**
     * @param  array{username: string, email: string, name: string, password: string, role: string}  $input
     */
    private function create(UserAccountRepositoryInterface $users, array $input): void
    {
        $user = $users->create([
            'username' => $input['username'],
            'email' => $input['email'],
            'name' => $input['name'],
            'password' => $input['password'],
            'auth_source' => AuthSource::Local,
            'is_active' => true,
        ]);

        $users->giveRole($user, $input['role']);

        AuditLog::record('identity.local_account_created', [
            'user_id' => $user->getKey(),
            'username' => $user->username,
            'role' => $input['role'],
            'created_via' => 'console',
        ]);

        $this->info(sprintf('%s can now sign in with a local password.', $user->username));
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function secretText(): string
    {
        $secret = $this->secret('Password (input hidden)');

        return is_string($secret) ? $secret : '';
    }
}
