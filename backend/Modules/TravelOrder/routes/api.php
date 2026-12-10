<?php

use Illuminate\Support\Facades\Route;
use Modules\TravelOrder\Http\Controllers\MasterRateController;
use Modules\TravelOrder\Http\Controllers\MasterRegionController;
use Modules\TravelOrder\Http\Controllers\TravelOrderController;
use Modules\TravelOrder\Http\Controllers\TravelOrderGroupController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::prefix('travel-orders')->group(function () {
        Route::get('/', [TravelOrderController::class, 'index'])->middleware('permission:travel-order.view');
        Route::get('/department-lock', [TravelOrderController::class, 'departmentLock'])->middleware('permission:travel-order.create');
        Route::post('/', [TravelOrderController::class, 'store'])->middleware('permission:travel-order.create');

        Route::put('/{id}/gmo/schedule', [TravelOrderController::class, 'updateGmoSchedule'])->middleware(['permission:travel-order.approve', 'can:travel-order.approve,id']);
        Route::post('/{id}/gmo/booking-items', [TravelOrderController::class, 'updateGmoBookingItems'])->middleware(['permission:travel-order.approve', 'can:travel-order.approve,id']);
        Route::post('/{id}/gmo/cancellations/{itemType}', [TravelOrderController::class, 'cancelGmoBookingItem'])->middleware(['permission:travel-order.approve', 'can:travel-order.approve,id', 'can:travel-order.approve,itemType']);
        Route::put('/{id}/gmo/cancellations/{itemType}/refund', [TravelOrderController::class, 'updateGmoRefund'])->middleware(['permission:travel-order.approve', 'can:travel-order.approve,id', 'can:travel-order.approve,itemType']);
        Route::post('/{id}/gmo/resend-email', [TravelOrderController::class, 'resendGmoBookingEmail'])->middleware(['permission:travel-order.approve', 'can:travel-order.approve,id']);

        Route::get('/{id}', [TravelOrderController::class, 'show'])->middleware('permission:travel-order.view');
        Route::get('/{id}/pdf', [TravelOrderController::class, 'pdf'])->middleware('permission:travel-order.view');
        Route::get('/{id}/history', [TravelOrderController::class, 'history'])->middleware('permission:travel-order.view');
        Route::put('/{id}', [TravelOrderController::class, 'update'])->middleware(['permission:travel-order.create', 'can:travel-order.create,id']);

        Route::post('/{id}/approve', [TravelOrderController::class, 'approve'])->middleware(['permission:travel-order.approve', 'can:travel-order.approve,id']);
        Route::post('/{id}/reject', [TravelOrderController::class, 'reject'])->middleware(['permission:travel-order.approve', 'can:travel-order.approve,id']);
        Route::post('/{id}/cancel', [TravelOrderController::class, 'cancel'])->middleware(['permission:travel-order.create', 'can:travel-order.create,id']);
        Route::post('/{id}/revision', [TravelOrderController::class, 'revision'])->middleware(['permission:travel-order.approve', 'can:travel-order.approve,id']);
        Route::post('/{id}/complete-gmo-processing', [TravelOrderController::class, 'completeGmoProcessing'])->middleware(['permission:travel-order.approve', 'can:travel-order.approve,id']);

        Route::post('/{id}/advance-open/approve', [TravelOrderController::class, 'approveAdvanceOpen'])->middleware(['permission:travel-order.approve', 'can:travel-order.approve,id']);
        Route::post('/{id}/advance-open/decline', [TravelOrderController::class, 'declineAdvanceOpen'])->middleware(['permission:travel-order.approve', 'can:travel-order.approve,id']);
        Route::get('group-trip/users', [TravelOrderGroupController::class, 'users'])->middleware('permission:travel-order.update');
    });

    Route::prefix('travel-order-groups')->group(function () {
        Route::get('/my', [TravelOrderGroupController::class, 'my'])->middleware('permission:travel-order.create');
        Route::get('/activity-categories', [TravelOrderGroupController::class, 'activityCategories'])->middleware('permission:travel-order.update');

        Route::get('/', [TravelOrderGroupController::class, 'index'])->middleware('permission:travel-order.update');
        Route::post('/', [TravelOrderGroupController::class, 'store'])->middleware('permission:travel-order.update');
        Route::get('/{id}', [TravelOrderGroupController::class, 'show'])->middleware('permission:travel-order.update');

        Route::put('/{id}', [TravelOrderGroupController::class, 'update'])->middleware(['permission:travel-order.update', 'can:travel-order.update,id']);
        Route::delete('/{id}', [TravelOrderGroupController::class, 'destroy'])->middleware(['permission:travel-order.delete', 'can:travel-order.delete,id']);

        Route::post('/{id}/open', [TravelOrderGroupController::class, 'open'])->middleware(['permission:travel-order.update', 'can:travel-order.update,id']);
        Route::post('/{id}/close', [TravelOrderGroupController::class, 'close'])->middleware(['permission:travel-order.update', 'can:travel-order.update,id']);

        Route::post('/{id}/members', [TravelOrderGroupController::class, 'addMembers'])->middleware(['permission:travel-order.update', 'can:travel-order.update,id']);
        Route::delete('/{id}/members/{userId}', [TravelOrderGroupController::class, 'removeMember'])->middleware(['permission:travel-order.update', 'can:travel-order.update,id', 'can:travel-order.update,userId']);
    });
    Route::apiResource('master-regions', MasterRegionController::class)
        ->middlewareFor(['index', 'show'], 'permission:travel-order.view')
        ->middlewareFor('store', 'permission:master-region.create')
        ->middlewareFor('update', ['permission:master-region.update', 'can:master-region.update,master_region'])
        ->middlewareFor('destroy', ['permission:master-region.delete', 'can:master-region.delete,master_region']);

    Route::get('master-rates/limits', [MasterRateController::class, 'limits'])->middleware('permission:travel-order.create');

    Route::apiResource('master-rates', MasterRateController::class)
        ->middlewareFor(['index', 'show'], 'permission:travel-order.view')
        ->middlewareFor('store', 'permission:master-rate.create')
        ->middlewareFor('update', ['permission:master-rate.update', 'can:master-rate.update,master_rate'])
        ->middlewareFor('destroy', ['permission:master-rate.delete', 'can:master-rate.delete,master_rate']);
});
