<?php

use App\Http\Controllers\Ticketing\TicketingController;
use App\Http\Controllers\Ticketing\TicketRoutingPreferenceController;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

Route::prefix('ticket')->name('ticket.')->group(function () {
    Route::get('/', [TicketingController::class, 'index'])->name('index');
    Route::get('/create', [TicketingController::class, 'create'])->name('create');
    Route::post('/', [TicketingController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('store');
    Route::get('/my-tickets', [TicketingController::class, 'myTickets'])->name('my-tickets');
    Route::get('/tasks', [TicketingController::class, 'tasks'])->name('tasks');
    Route::post('/bulk-assign', [TicketingController::class, 'bulkAssign'])
        ->middleware(['can:assign-ticket', 'throttle:20,1'])
        ->name('bulk-assign');
    Route::get('/tasks/poll', [TicketingController::class, 'tasksPoll'])->name('tasks-poll');
    Route::get('/task', [TicketingController::class, 'tasks']); // Alias for backward compatibility
    Route::get('/history', [TicketingController::class, 'history'])->name('history');
    Route::get('/luna', [TicketingController::class, 'luna'])->name('luna');
    Route::post('/luna/suggest', [TicketingController::class, 'lunaSuggest'])
        ->middleware('throttle:60,1')
        ->name('luna-suggest');
    Route::post('/luna/chat', [TicketingController::class, 'lunaChat'])
        ->middleware('throttle:60,1')
        ->name('luna-chat');

    Route::prefix('routing-preferences')
        ->name('routing.')
        ->middleware(PermissionMiddleware::class.':manage-ticket-routing|assign-ticket')
        ->group(function () {
            Route::get('/', [TicketRoutingPreferenceController::class, 'index'])->name('index');
            Route::patch('/services/bulk', [TicketRoutingPreferenceController::class, 'bulkUpdateServices'])
                ->middleware('throttle:30,1')
                ->name('services.bulk-update');
            Route::patch('/services/{service}', [TicketRoutingPreferenceController::class, 'updateService'])
                ->middleware('throttle:30,1')
                ->name('services.update');
            Route::patch('/staff/bulk', [TicketRoutingPreferenceController::class, 'bulkUpdateStaff'])
                ->middleware('throttle:30,1')
                ->name('staff.bulk-update');
            Route::patch('/staff/{user}', [TicketRoutingPreferenceController::class, 'updateStaffEligibility'])
                ->middleware('throttle:30,1')
                ->name('staff.update');
        });

    Route::get('/{ticket}', [TicketingController::class, 'show'])->name('show');
    Route::post('/{ticket}/reply', [TicketingController::class, 'reply'])
        ->middleware('throttle:30,1')
        ->name('reply');
    Route::patch('/{ticket}/status', [TicketingController::class, 'updateStatus'])
        ->middleware('throttle:30,1')
        ->name('update-status');
    Route::patch('/{ticket}/assign', [TicketingController::class, 'assign'])
        ->middleware('throttle:30,1')
        ->name('assign');
    Route::delete('/{ticket}/team/{member}', [TicketingController::class, 'removeTeamMember'])
        ->middleware('throttle:20,1')
        ->name('team.remove');
    Route::patch('/{ticket}/cancel', [TicketingController::class, 'cancel'])
        ->middleware('throttle:30,1')
        ->name('cancel');
    Route::patch('/{ticket}/override-scope', [TicketingController::class, 'overrideScope'])
        ->middleware('throttle:30,1')
        ->name('override-scope');
    Route::patch('/{ticket}/link-inventory', [TicketingController::class, 'linkInventory'])
        ->middleware('throttle:30,1')
        ->name('link-inventory');
    Route::patch('/{ticket}/inventory/{inventoryItem}/outcome', [TicketingController::class, 'updateAssetOutcome'])
        ->middleware('throttle:30,1')
        ->name('update-asset-outcome');
});
