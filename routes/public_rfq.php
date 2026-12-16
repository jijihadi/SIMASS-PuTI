<?php

use App\Http\Controllers\PublicRfqController;
use Illuminate\Support\Facades\Route;

Route::prefix('rfq')->name('rfq.')->group(function () {
    Route::get('/{token}', [PublicRfqController::class, 'show'])
        ->middleware('throttle:60,1')
        ->name('show');
    Route::get('/{token}/xlsx', [PublicRfqController::class, 'exportXlsx'])
        ->middleware('throttle:30,1')
        ->name('xlsx');
    Route::get('/{token}/csv', [PublicRfqController::class, 'exportCsv'])
        ->middleware('throttle:30,1')
        ->name('csv');
    Route::post('/{token}', [PublicRfqController::class, 'submit'])
        ->middleware('throttle:10,1')
        ->name('submit');
});
