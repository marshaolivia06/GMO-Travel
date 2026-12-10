<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\MasterManagement\Http\Controllers\CategoryController;
use Modules\MasterManagement\Http\Controllers\DepartmentController;
use Modules\MasterManagement\Http\Controllers\MasterEmployeeController;
use Modules\MasterManagement\Http\Controllers\SectionController;

Route::middleware(['auth:sanctum'])
    ->prefix('v1')
    ->group(function () {

        Route::apiResource(
            'master-management/categories',
            CategoryController::class
        )->middlewareFor(['index', 'show'], 'permission:master-management.view')
            ->middlewareFor('store', 'permission:master-management.create')
            ->middlewareFor('update', ['permission:master-management.update', 'can:master-management.update,category'])
            ->middlewareFor('destroy', ['permission:master-management.delete', 'can:master-management.delete,category']);

        Route::get(
            'master-management/departments/options',
            [DepartmentController::class, 'options']
        )->middleware('permission:travel-order.create');

        Route::apiResource(
            'master-management/departments',
            DepartmentController::class
        )->middlewareFor(['index', 'show'], 'permission:master-management.view')
            ->middlewareFor('store', 'permission:master-management.create')
            ->middlewareFor('update', ['permission:master-management.update', 'can:master-management.update,department'])
            ->middlewareFor('destroy', ['permission:master-management.delete', 'can:master-management.delete,department']);

        Route::get(
            'master-management/sections/my-section',
            [SectionController::class, 'mySection']
        )->middleware('permission:travel-order.create');

        Route::get(
            'master-management/sections/options',
            [SectionController::class, 'options']
        )->middleware('permission:master-management.view');

        Route::apiResource(
            'master-management/sections',
            SectionController::class
        )->middlewareFor(['index', 'show'], 'permission:master-management.view')
            ->middlewareFor('store', 'permission:master-management.create')
            ->middlewareFor('update', ['permission:master-management.update', 'can:master-management.update,section'])
            ->middlewareFor('destroy', ['permission:master-management.delete', 'can:master-management.delete,section']);

        Route::apiResource('master-employees', MasterEmployeeController::class)
            ->middlewareFor(['index', 'show'], 'permission:master-employee.view')
            ->middlewareFor('store', 'permission:master-employee.create')
            ->middlewareFor('update', ['permission:master-employee.update', 'can:master-employee.update,master_employee'])
            ->middlewareFor('destroy', ['permission:master-employee.delete', 'can:master-employee.delete,master_employee']);
    });
