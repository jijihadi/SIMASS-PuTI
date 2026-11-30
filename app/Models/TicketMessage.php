<?php

namespace App\Models;

use Database\Factories\TicketMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketMessage extends Model
{
    /** @use HasFactory<TicketMessageFactory> */
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'user_id',
        'sender_type',
        'message',
        'attachment',
        'is_internal',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Format message safely: escape HTML first, then convert **bold** to <strong> and newlines to <br>.
     */
    public function getFormattedMessageAttribute(): string
    {
        $escaped = e((string) $this->message);
        $formatted = preg_replace('/\*\*([^*\r\n]+?)\*\*/', '<strong>$1</strong>', $escaped) ?? $escaped;

        return nl2br($formatted, false);
    }
}
