<?php

namespace App\Providers;

use Modules\UserManagement\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private const PERMISSION_GATE_ABILITIES = [
        'travel-order.create',
        'travel-order.approve',
        'travel-order.update',
        'travel-order.delete',
        'master-region.update',
        'master-region.delete',
        'master-rate.update',
        'master-rate.delete',
        'user-management.update',
        'user-management.delete',
        'external-form-request.create',
        'external-form-request.approve',
        'annual-ticket.create',
        'annual-ticket.approve',
        'master-dependent.update',
        'master-dependent.delete',
        'authority-matrix.update',
        'authority-matrix.delete',
        'master-management.update',
        'master-management.delete',
        'master-employee.update',
        'master-employee.delete',
        'travel-expense-report.create',
        'travel-expense-report.approve',
        'travel-expense-report.update',
        'travel-expense-report.delete',
        'master-sk-rules.update',
        'master-sk-rules.delete',
        'master-other-limit.update',
        'master-other-limit.delete',
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $identifier = (string) $request->input('identifier', $request->input('email', ''));

            return [
                Limit::perMinute(5)->by($identifier.'|'.$request->ip()),
                Limit::perMinute(30)->by($request->ip()),
            ];
        });

        foreach (self::PERMISSION_GATE_ABILITIES as $permission) {
            Gate::define($permission, fn (User $user): bool => $user->checkPermissionTo($permission));
        }
    }
}
