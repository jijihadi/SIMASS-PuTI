<?php

namespace App\Observers;

use App\Events\TicketCreated;
use App\Events\TicketStatusUpdated;
use App\Models\Ticket;
use App\Services\PublicServiceHealthService;

class TicketObserver
{
    /**
     * Handle the Ticket "created" event.
     */
    public function created(Ticket $ticket): void
    {
        if ($ticket->inventory_item_id) {
            $ticket->inventoryItems()->syncWithoutDetaching([$ticket->inventory_item_id]);
        }

        if ($ticket->source_channel === 'ning_webhook' || $ticket->category === 'Jaringan & Internet') {
            PublicServiceHealthService::forgetCache();
        }

        TicketCreated::dispatch($ticket);
    }

    /**
     * Handle the Ticket "updated" event.
     */
    public function updated(Ticket $ticket): void
    {
        if ($ticket->wasChanged('inventory_item_id') && $ticket->inventory_item_id) {
            $ticket->inventoryItems()->syncWithoutDetaching([$ticket->inventory_item_id]);
        }

        if ($ticket->wasChanged(['status', 'priority', 'location', 'resolved_at'])
            && ($ticket->source_channel === 'ning_webhook' || $ticket->category === 'Jaringan & Internet')
        ) {
            PublicServiceHealthService::forgetCache();
        }

        if ($ticket->wasChanged(['status', 'scope', 'assigned_to'])) {
            TicketStatusUpdated::dispatch($ticket);
        }
    }
}
