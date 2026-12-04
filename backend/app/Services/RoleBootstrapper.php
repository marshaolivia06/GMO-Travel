<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\RoleName;
use App\Helpers\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

final class RoleBootstrapper
{
    public function __construct(private readonly Config $config) {}

    public function ensureFor(User $user): void
    {
        if (! $this->isListed($user) || $user->hasRole(RoleName::Admin->value)) {
            return;
        }

        try {
            $user->assignRole(RoleName::Admin->value);
        } catch (RoleDoesNotExist) {
            Log::error('A bootstrap administrator could not be granted: the role catalogue has not been seeded.', [
                'role' => RoleName::Admin->value,
            ]);

            return;
        }

        AuditLog::record('identity.bootstrap_admin_granted', [
            'user_id' => $user->getKey(),
            'username' => $user->username,
        ]);
    }

    private function isListed(User $user): bool
    {
        /** @var array<int, string> $listed */
        $listed = $this->config->get('governance.bootstrap_admins', []);

        return in_array(mb_strtolower($user->username), $listed, true);
    }
}
