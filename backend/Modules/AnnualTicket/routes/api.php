<?php

use Illuminate\Support\Facades\Route;
use Modules\AnnualTicket\Http\Controllers\AnnualTicketController;
use Modules\AnnualTicket\Http\Controllers\MasterDependentController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::middleware('permission:annual-ticket.view')->group(function () {
        Route::get('annualtickets/quota', [AnnualTicketController::class, 'quota']);
        Route::get('annualtickets/{id}/history', [AnnualTicketController::class, 'history']);
        Route::get('annualtickets/{id}/pdf', [AnnualTicketController::class, 'pdf']);
        Route::get('master-dependents/my-dependents', [MasterDependentController::class, 'myDependents']);
    });

    Route::middleware('permission:annual-ticket.create')->group(function () {
        Route::post('annualtickets', [AnnualTicketController::class, 'store']);
        Route::post('annualtickets/{id}/resubmit', [AnnualTicketController::class, 'resubmit'])->middleware('can:annual-ticket.create,id');
        Route::post('annualtickets/{id}/cancel-request', [AnnualTicketController::class, 'cancelRequest'])->middleware('can:annual-ticket.create,id');
    });

    Route::middleware('permission:annual-ticket.approve')->group(function () {
        Route::post('annualtickets/{id}/check', [AnnualTicketController::class, 'check'])->middleware('can:annual-ticket.approve,id');
        Route::post('annualtickets/{id}/approve', [AnnualTicketController::class, 'approve'])->middleware('can:annual-ticket.approve,id');
        Route::post('annualtickets/{id}/revision', [AnnualTicketController::class, 'revision'])->middleware('can:annual-ticket.approve,id');
        Route::post('annualtickets/{id}/process', [AnnualTicketController::class, 'process'])->middleware('can:annual-ticket.approve,id');
        Route::post('annualtickets/{id}/schedule', [AnnualTicketController::class, 'updateSchedule'])->middleware('can:annual-ticket.approve,id');
        Route::post('annualtickets/{id}/booking-documents', [AnnualTicketController::class, 'updateBookingDocuments'])->middleware('can:annual-ticket.approve,id');
        Route::post('annualtickets/{id}/legs/{legId}/cancel', [AnnualTicketController::class, 'cancelLeg'])->middleware(['can:annual-ticket.approve,id', 'can:annual-ticket.approve,legId']);
        Route::post('annualtickets/{id}/legs/{legId}/refund', [AnnualTicketController::class, 'updateLegRefund'])->middleware(['can:annual-ticket.approve,id', 'can:annual-ticket.approve,legId']);
        Route::post('annualtickets/{id}/resend-email', [AnnualTicketController::class, 'resendEmail'])->middleware('can:annual-ticket.approve,id');
        Route::post('annualtickets/{id}/cancel-finalize', [AnnualTicketController::class, 'cancelFinalize'])->middleware('can:annual-ticket.approve,id');
        Route::post('annualtickets/{id}/cancel-reject', [AnnualTicketController::class, 'cancelReject'])->middleware('can:annual-ticket.approve,id');
    });

    Route::get('annualtickets', [AnnualTicketController::class, 'index'])
        ->middleware('permission:annual-ticket.view');

    Route::middleware('permission:master-dependent.view')->group(function () {
        Route::get('master-dependents/employee-options', [MasterDependentController::class, 'employeeOptions']);
        Route::get('master-dependents', [MasterDependentController::class, 'index']);
    });

    Route::middleware('permission:master-dependent.create')->group(function () {
        Route::post('master-dependents', [MasterDependentController::class, 'store']);
    });

    Route::middleware('permission:master-dependent.update')->group(function () {
        Route::put('master-dependents/{employeeId}', [MasterDependentController::class, 'update'])->middleware('can:master-dependent.update,employeeId');
    });

    Route::middleware('permission:master-dependent.delete')->group(function () {
        Route::delete('master-dependents/{employeeId}', [MasterDependentController::class, 'destroy'])->middleware('can:master-dependent.delete,employeeId');
    });
});
