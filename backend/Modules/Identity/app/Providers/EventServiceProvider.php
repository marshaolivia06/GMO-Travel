<?php

declare(strict_types=1);

namespace Modules\Identity\Providers;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Identity\Listeners\AuditAuthenticationFailures;
use Modules\Identity\Listeners\GrantBootstrapAdmin;

class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        Login::class => [
            GrantBootstrapAdmin::class,
        ],
        Failed::class => [
            AuditAuthenticationFailures::class.'@handleFailed',
        ],
        Lockout::class => [
            AuditAuthenticationFailures::class.'@handleLockout',
        ],
    ];

    /**
     * @var bool
     */
    protected static $shouldDiscoverEvents = false;

    protected function configureEmailVerification(): void {}
}
