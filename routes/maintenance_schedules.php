<?php

use App\Http\Controllers\Inventory\MaintenanceScheduleController;
use Illuminate\Support\Facades\Route;

Route::prefix('schedules')
    ->name('schedules.')
    ->middleware('can:manage-maintenance')
    ->group(function (): void {
        Route::post('/', [MaintenanceScheduleController::class, 'store'])->name('store');
        Route::put('/{schedule}', [MaintenanceScheduleController::class, 'update'])->name('update');
        Route::patch('/{schedule}/toggle', [MaintenanceScheduleController::class, 'toggle'])->name('toggle');
        Route::delete('/{schedule}', [MaintenanceScheduleController::class, 'destroy'])->name('destroy');
        Route::post('/{schedule}/start', [MaintenanceScheduleController::class, 'start'])
            ->middleware('throttle:20,1')
            ->name('start');
    });
