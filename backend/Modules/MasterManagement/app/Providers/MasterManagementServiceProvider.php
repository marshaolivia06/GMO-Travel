<?php

namespace Modules\MasterManagement\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\MasterManagement\Repositories\CategoryRepository;
use Modules\MasterManagement\Repositories\CategoryRepositoryInterface;
use Modules\MasterManagement\Repositories\MasterEmployeeRepository;
use Modules\MasterManagement\Repositories\MasterEmployeeRepositoryInterface;
use Nwidart\Modules\Support\ModuleServiceProvider;

class MasterManagementServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'MasterManagement';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'mastermanagement';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    // protected array $commands = [];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->bind(CategoryRepositoryInterface::class, CategoryRepository::class);
        $this->app->bind(MasterEmployeeRepositoryInterface::class, MasterEmployeeRepository::class);
    }

    /**
     * Define module schedules.
     *
     * @param  $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }
}
