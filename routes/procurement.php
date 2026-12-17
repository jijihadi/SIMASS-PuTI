<?php

use App\Http\Controllers\Inventory\ProcurementController;
use Illuminate\Support\Facades\Route;

Route::prefix('procurements')->name('procurements.')->group(function () {
    Route::get('/', [ProcurementController::class, 'index'])
        ->middleware('can:view-inventory')
        ->name('index');
    Route::get('/create', [ProcurementController::class, 'create'])
        ->middleware('can:manage-inventory')
        ->name('create');
    Route::post('/', [ProcurementController::class, 'store'])
        ->middleware(['can:manage-inventory', 'throttle:20,1'])
        ->name('store');

    Route::post('/escalate-ticket/{ticket}', [ProcurementController::class, 'escalateTicket'])
        ->middleware('throttle:20,1')
        ->name('escalate-ticket');
    Route::post('/escalate-batch/{batch}', [ProcurementController::class, 'escalateBulkBatch'])
        ->middleware('throttle:20,1')
        ->name('escalate-batch');

    Route::get('/{procurement}', [ProcurementController::class, 'show'])
        ->middleware('can:view-inventory')
        ->name('show');
    Route::post('/{procurement}/items', [ProcurementController::class, 'addItem'])
        ->middleware('can:manage-inventory')
        ->name('items.store');
    Route::patch('/{procurement}/items/{item}/reference', [ProcurementController::class, 'updateItemReference'])
        ->middleware('can:manage-inventory')
        ->name('items.reference');
    Route::patch('/{procurement}/submit-spec', [ProcurementController::class, 'submitSpec'])
        ->middleware('can:manage-inventory')
        ->name('submit-spec');
    Route::patch('/{procurement}/approve', [ProcurementController::class, 'approve'])
        ->name('approve');
    Route::post('/{procurement}/documents', [ProcurementController::class, 'saveDocument'])
        ->middleware('can:manage-inventory')
        ->name('documents.store');
    Route::get('/{procurement}/documents/{document}/print', [ProcurementController::class, 'printDocument'])
        ->middleware('can:view-inventory')
        ->name('documents.print');
    Route::get('/{procurement}/documents/{document}/xlsx', [ProcurementController::class, 'exportDocumentXlsx'])
        ->middleware('can:view-inventory')
        ->name('documents.xlsx');
    Route::post('/{procurement}/snapshots', [ProcurementController::class, 'freezeSnapshot'])
        ->middleware('can:manage-inventory')
        ->name('snapshots.freeze');
    Route::get('/{procurement}/rab-xlsx', [ProcurementController::class, 'exportRabXlsx'])
        ->middleware('can:view-inventory')
        ->name('rab.xlsx');
    Route::get('/{procurement}/rab-csv', [ProcurementController::class, 'exportRabCsv'])
        ->middleware('can:view-inventory')
        ->name('rab.csv');
    Route::post('/{procurement}/rfq-invites', [ProcurementController::class, 'createRfqInvite'])
        ->middleware(['can:manage-inventory', 'throttle:20,1'])
        ->name('rfq.store');
    Route::patch('/{procurement}/rfq-invites/{invite}/revision', [ProcurementController::class, 'requestRevision'])
        ->middleware('can:manage-inventory')
        ->name('rfq.revision');
    Route::patch('/{procurement}/rfq-invites/{invite}/award', [ProcurementController::class, 'awardInvite'])
        ->name('rfq.award');
    Route::get('/{procurement}/rfq-invites/{invite}/quote-pdf', [ProcurementController::class, 'downloadVendorQuote'])
        ->middleware('can:view-inventory')
        ->name('rfq.quote-pdf');
    Route::post('/{procurement}/commission', [ProcurementController::class, 'commission'])
        ->middleware(['can:manage-inventory', 'throttle:20,1'])
        ->name('commission');
    Route::patch('/{procurement}/cancel', [ProcurementController::class, 'cancel'])
        ->middleware('can:manage-inventory')
        ->name('cancel');
});
