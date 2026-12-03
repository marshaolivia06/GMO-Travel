<?php

declare(strict_types=1);

use App\Enums\PermissionName;
use Illuminate\Support\Facades\Route;
use Modules\Identity\Http\Controllers\AuthController;
use Modules\Identity\Http\Controllers\RoleController;

Route::prefix('v1/auth')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('auth.login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', [AuthController::class, 'me'])->name('auth.me');
    });
});

Route::prefix('v1/admin')->middleware('auth:sanctum')->group(function (): void {
    Route::get('roles', [RoleController::class, 'index'])
        ->middleware('can:'.PermissionName::RolesView->value)
        ->name('admin.roles.index');

    Route::post('roles', [RoleController::class, 'store'])
        ->middleware('can:'.PermissionName::RolesManage->value)
        ->name('admin.roles.store');

    Route::put('roles/{role}', [RoleController::class, 'update'])
        ->middleware('can:update,role')
        ->name('admin.roles.update');

    Route::delete('roles/{role}', [RoleController::class, 'destroy'])
        ->middleware('can:delete,role')
        ->name('admin.roles.destroy');
});
