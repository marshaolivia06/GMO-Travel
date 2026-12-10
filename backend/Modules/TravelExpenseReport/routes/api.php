<?php

use Illuminate\Support\Facades\Route;
use Modules\TravelExpenseReport\Http\Controllers\MasterOtherLimitController;
use Modules\TravelExpenseReport\Http\Controllers\MasterSkRuleController;
use Modules\TravelExpenseReport\Http\Controllers\TravelExpenseReportController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::middleware('permission:travel-expense-report.view')->group(function () {
        Route::get('travel-expense-reports', [TravelExpenseReportController::class, 'index']);
        Route::get('travel-expense-reports/config', [TravelExpenseReportController::class, 'config']);
        Route::get('travel-expense-reports/pay-for-others-rates', [TravelExpenseReportController::class, 'payForOthersRates']);
        Route::get('travel-expense-reports/{id}', [TravelExpenseReportController::class, 'show']);
        Route::get('travel-expense-reports/{id}/history', [TravelExpenseReportController::class, 'history']);
        Route::get('travel-expense-reports/{id}/pdf', [TravelExpenseReportController::class, 'pdf']);
    });

    Route::middleware('permission:travel-expense-report.create')->group(function () {
        Route::post('travel-expense-reports', [TravelExpenseReportController::class, 'store']);
        Route::post('travel-expense-reports/travel-order', [TravelExpenseReportController::class, 'storeTravelOrder']);
        Route::post('travel-expense-reports/{id}/submit', [TravelExpenseReportController::class, 'submit'])->middleware('can:travel-expense-report.create,id');
    });

    Route::middleware('permission:travel-expense-report.approve')->group(function () {
        Route::post('travel-expense-reports/{id}/check', [TravelExpenseReportController::class, 'check'])->middleware('can:travel-expense-report.approve,id');
        Route::post('travel-expense-reports/{id}/approve', [TravelExpenseReportController::class, 'approve'])->middleware('can:travel-expense-report.approve,id');
        Route::post('travel-expense-reports/{id}/revision', [TravelExpenseReportController::class, 'revision'])->middleware('can:travel-expense-report.approve,id');
    });

    Route::middleware('permission:travel-expense-report.update')->group(function () {
        Route::post('travel-expense-reports/{id}/update', [TravelExpenseReportController::class, 'update'])->middleware('can:travel-expense-report.update,id');
        Route::delete('travel-expense-reports/{id}/attachments/{attachmentId}', [TravelExpenseReportController::class, 'deleteAttachment'])->middleware(['can:travel-expense-report.update,id', 'can:travel-expense-report.update,attachmentId']);
    });

    Route::middleware('permission:travel-expense-report.delete')->group(function () {
        Route::delete('travel-expense-reports/{id}', [TravelExpenseReportController::class, 'destroy'])->middleware('can:travel-expense-report.delete,id');
    });

    Route::apiResource('master-sk-rules', MasterSkRuleController::class)
        ->middlewareFor(['index', 'show'], 'permission:travel-expense-report.view')
        ->middlewareFor('store', 'permission:master-sk-rules.create')
        ->middlewareFor('update', ['permission:master-sk-rules.update', 'can:master-sk-rules.update,master_sk_rule'])
        ->middlewareFor('destroy', ['permission:master-sk-rules.delete', 'can:master-sk-rules.delete,master_sk_rule']);

    Route::apiResource('master-other-limits', MasterOtherLimitController::class)
        ->middlewareFor(['index', 'show'], 'permission:travel-expense-report.view')
        ->middlewareFor('store', 'permission:master-other-limit.create')
        ->middlewareFor('update', ['permission:master-other-limit.update', 'can:master-other-limit.update,master_other_limit'])
        ->middlewareFor('destroy', ['permission:master-other-limit.delete', 'can:master-other-limit.delete,master_other_limit']);
});
