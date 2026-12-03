<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Helpers\AuditLog;
use App\Models\User;
use App\Repositories\UserAccountRepositoryInterface;
use Illuminate\Console\Command;

final class GrantRole extends Command
{
    protected $signature = 'user:grant-role {username} {role}';

    protected $description = 'Give a role to an existing account';

    public function handle(UserAccountRepositoryInterface $users): int
    {
        $role = $this->text($this->argument('role'));

        if (! $users->roleExists($role)) {
            $this->error(sprintf('Unknown role. Known roles: %s', implode(', ', $users->roleNames())));

            return self::FAILURE;
        }

        $user = $users->findByUsername($this->text($this->argument('username')));

        if (! $user instanceof User) {
            $this->error('No account carries that username. A directory account has to sign in once before a role can be given.');

            return self::FAILURE;
        }

        if ($user->hasRole($role)) {
            $this->info(sprintf('%s already holds the %s role.', $user->username, $role));

            return self::SUCCESS;
        }

        $users->giveRole($user, $role);

        AuditLog::record('identity.role_granted', [
            'user_id' => $user->getKey(),
            'username' => $user->username,
            'role' => $role,
            'granted_via' => 'console',
        ]);

        $this->info(sprintf('%s now holds the %s role.', $user->username, $role));

        return self::SUCCESS;
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
