<?php

namespace App\Models;

use Database\Factories\TicketMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;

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
     * Pesan siap tampil. Pesan sistem & Luna ditulis aplikasi dengan **tebal** / *miring*,
     * jadi hanya itu yang diformat; teks manusia tetap polos. Escape dulu → aman dari XSS.
     */
    public function formattedMessage(): HtmlString
    {
        $html = e($this->message);

        if (in_array($this->sender_type, ['system', 'ai_luna'], true)) {
            $html = preg_replace(
                ['/\*\*(.+?)\*\*/s', '/\*(\S(?:.*?\S)?)\*/s'],
                ['<strong>$1</strong>', '<em>$1</em>'],
                $html,
            );
        }

        return new HtmlString(nl2br($html));
    }
}
