<?php

use App\Http\Controllers\Api\V1\LunaKnowledgeBaseController;
use App\Http\Controllers\Api\V1\LunaRealtimeAuthController;
use App\Http\Controllers\Api\V1\LunaTicketApiController;
use App\Http\Controllers\Api\V1\NingWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/luna')
    ->name('api.v1.luna.')
    ->middleware(['throttle:60,1', 'luna.api'])
    ->group(function () {
        // Catalog & Live Master Data
        Route::get('/catalog', [LunaTicketApiController::class, 'catalog'])->name('catalog');

        // Tickets (WhatsApp / AI Integration)
        Route::get('/tickets', [LunaTicketApiController::class, 'index'])->name('tickets.index');
        Route::post('/tickets', [LunaTicketApiController::class, 'store'])->name('tickets.store');
        Route::get('/tickets/{ticket_number}', [LunaTicketApiController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket_number}/reply', [LunaTicketApiController::class, 'reply'])->name('tickets.reply');
        Route::post('/tickets/{ticket_number}/cancel', [LunaTicketApiController::class, 'cancel'])->name('tickets.cancel');

        // Technician Hotline Actions (WhatsApp -> SIMASS API)
        Route::get('/technicians/tickets', [LunaTicketApiController::class, 'technicianTickets'])->name('technicians.tickets');
        Route::post('/tickets/{ticket_number}/technician-reply', [LunaTicketApiController::class, 'technicianReply'])->name('tickets.technician-reply');
        Route::post('/tickets/{ticket_number}/status', [LunaTicketApiController::class, 'technicianStatus'])->name('tickets.status');
        Route::post('/tickets/{ticket_number}/complete', [LunaTicketApiController::class, 'completeByTechnician'])->name('tickets.complete');

        // Realtime (Reverb) — tanda tangan channel luna.tickets
        Route::post('/realtime/auth', LunaRealtimeAuthController::class)->name('realtime.auth');

        // Knowledge Base (Sync & CRUD for External AI Repo)
        Route::get('/knowledge-base', [LunaKnowledgeBaseController::class, 'index'])->name('kb.index');
        Route::post('/knowledge-base', [LunaKnowledgeBaseController::class, 'store'])->name('kb.store');
        Route::get('/knowledge-base/{document}', [LunaKnowledgeBaseController::class, 'show'])->name('kb.show');
        Route::put('/knowledge-base/{document}', [LunaKnowledgeBaseController::class, 'update'])->name('kb.update');
        Route::delete('/knowledge-base/{document}', [LunaKnowledgeBaseController::class, 'destroy'])->name('kb.destroy');
    });

Route::prefix('v1/ning')
    ->name('api.v1.ning.')
    ->middleware(['throttle:120,1', 'ning.webhook'])
    ->group(function () {
        Route::post('/webhook', [NingWebhookController::class, 'handle'])->name('webhook');
    });
