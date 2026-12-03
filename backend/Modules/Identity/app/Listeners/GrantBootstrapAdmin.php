<?php

declare(strict_types=1);

namespace Modules\Identity\Listeners;

use App\Models\User;
use App\Services\RoleBootstrapper;
use Illuminate\Auth\Events\Login;

final class GrantBootstrapAdmin
{
    public function __construct(private readonly RoleBootstrapper $roles) {}

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->roles->ensureFor($event->user);
    }
}
