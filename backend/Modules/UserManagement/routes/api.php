<?php

use Illuminate\Support\Facades\Route;
use Modules\UserManagement\Http\Controllers\CompanyController;
use Modules\UserManagement\Http\Controllers\PermissionController;
use Modules\UserManagement\Http\Controllers\RoleController;
use Modules\UserManagement\Http\Controllers\UserController;

Route::middleware(['auth:sanctum'])
    ->prefix('v1')
    ->group(function () {

        Route::get('company/office-locations', [CompanyController::class, 'officeLocations'])
            ->middleware('permission:user-management.view');

        Route::get(
            'group-trip/users',
            [UserController::class, 'groupTripUsers']
        )->middleware('permission:user-management.view');

        Route::apiResource('users', UserController::class)
            ->middlewareFor(['index', 'show'], 'permission:user-management.view')
            ->middlewareFor('store', 'permission:user-management.create')
            ->middlewareFor('update', ['permission:user-management.update', 'can:user-management.update,user'])
            ->middlewareFor('destroy', ['permission:user-management.delete', 'can:user-management.delete,user']);

        Route::apiResource('roles', RoleController::class)
            ->middlewareFor(['index', 'show'], 'permission:user-management.view')
            ->middlewareFor('store', 'permission:user-management.create')
            ->middlewareFor('update', ['permission:user-management.update', 'can:user-management.update,role'])
            ->middlewareFor('destroy', ['permission:user-management.delete', 'can:user-management.delete,role']);

        Route::put(
            'permissions/sync',
            [PermissionController::class, 'sync']
        )->middleware('permission:user-management.update');

        Route::apiResource('permissions', PermissionController::class)
            ->middlewareFor(['index', 'show'], 'permission:user-management.view')
            ->middlewareFor('store', 'permission:user-management.create')
            ->middlewareFor('update', ['permission:user-management.update', 'can:user-management.update,permission'])
            ->middlewareFor('destroy', ['permission:user-management.delete', 'can:user-management.delete,permission']);
    });
