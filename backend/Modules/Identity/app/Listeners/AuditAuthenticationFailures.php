<?php

declare(strict_types=1);

namespace Modules\Identity\Listeners;

use App\Helpers\AuditLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;

final class AuditAuthenticationFailures
{
    public function handleFailed(Failed $event): void
    {
        AuditLog::record('identity.login_failed', [
            'identifier' => $event->credentials['identifier'] ?? $event->credentials['email'] ?? null,
            'guard' => $event->guard,
        ]);
    }

    public function handleLockout(Lockout $event): void
    {
        AuditLog::record('identity.login_locked_out', [
            'identifier' => $event->request->input('identifier'),
            'ip' => $event->request->ip(),
        ]);
    }
}
