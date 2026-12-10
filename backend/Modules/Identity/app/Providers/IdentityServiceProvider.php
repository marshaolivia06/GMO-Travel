<?php

declare(strict_types=1);

namespace Modules\Identity\Providers;

use App\Support\RouteRateLimits;
use Illuminate\Contracts\Config\Repository as Config;
use Modules\Identity\Directory\DirectoryInterface;
use Modules\Identity\Directory\LdapDirectory;
use Modules\Identity\Repositories\UserRepository;
use Modules\Identity\Repositories\UserRepositoryInterface;
use Nwidart\Modules\Support\ModuleServiceProvider;

class IdentityServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Identity';

    protected string $nameLower = 'identity';

    /**
     * @var array<int, class-string>
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        RouteRateLimits::perMinute([
            'login' => 20,
        ]);
    }

    public function register(): void
    {
        parent::register();

        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);

        $this->app->singleton(DirectoryInterface::class, static function ($app): LdapDirectory {
            $config = $app->make(Config::class);

            return new LdapDirectory(
                (bool) $config->get('ldap.enabled', false),
                (string) $config->get('ldap.default', 'default'),
            );
        });
    }
}
