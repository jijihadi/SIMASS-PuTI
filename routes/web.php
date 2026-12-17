<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\Presence\PresenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicLandingController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// Public Landing Page: Katalog Layanan & Networks Report
Route::get('/', [PublicLandingController::class, 'index'])->name('landing');
Route::get('/status/snapshot', [PublicLandingController::class, 'snapshot'])
    ->middleware('throttle:60,1')
    ->name('landing.snapshot');

// Public Vendor RFQ Quotation Portal (token-gated, no auth required)
require __DIR__.'/public_rfq.php';

// ---------------------------------------------------------
// Authentication Routes (guest only)
// ---------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/inside', [LoginController::class, 'index'])->name('login');
    Route::post('/inside', [LoginController::class, 'authenticate'])->middleware('throttle:20,1');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ---------------------------------------------------------
// Authenticated Routes
// ---------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/portal', [PortalController::class, 'index'])->name('portal');

    // Standardized Notifications Routes
    require __DIR__.'/notifications.php';

    // Presence Routes
    require __DIR__.'/presence.php';

    // PDF Export
    Route::get('/export-pdf', [PresenceController::class, 'exportPdf'])->name('export-pdf');

    // Ticketing Routes
    require __DIR__.'/ticketing.php';

    // Inventory & Maintenance Routes
    require __DIR__.'/inventory.php';

    // Admin Console Routes (Fase 2B)
    require __DIR__.'/admin.php';

    // Holiday Management (super-admin + staff only)
    Route::prefix('holiday')->name('holiday.')->middleware('can:manage-holiday')->group(function () {
        Route::get('/', [HolidayController::class, 'index'])->name('index');
        Route::get('/template', [HolidayController::class, 'template'])->name('template');
        Route::post('/import-csv', [HolidayController::class, 'importCsv'])
            ->middleware('throttle:10,1')
            ->name('import-csv');
        Route::post('/bulk-delete', [HolidayController::class, 'bulkDelete'])
            ->middleware('throttle:20,1')
            ->name('bulk-delete');
        Route::post('/', [HolidayController::class, 'store'])->name('store');
        Route::put('/{holiday}', [HolidayController::class, 'update'])->name('update');
        Route::delete('/{holiday}', [HolidayController::class, 'destroy'])->name('destroy');
    });

    // General Pages
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::middleware('can:manage-roles')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/seasonal', [SettingsController::class, 'updateSeasonal'])->name('settings.seasonal');
    });
    // Role & Permission (super-admin only)
    Route::get('/role-permission', [RolePermissionController::class, 'index'])
        ->middleware('can:manage-roles')
        ->name('role-permission');
    Route::get('/role-permission/{user}/edit', [RolePermissionController::class, 'edit'])
        ->middleware('can:manage-roles')
        ->name('role-permission.edit');
    Route::post('/role-permission/{user}', [RolePermissionController::class, 'update'])
        ->middleware('can:manage-roles')
        ->name('role-permission.update');
});
