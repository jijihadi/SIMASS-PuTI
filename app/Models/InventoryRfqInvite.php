<?php

namespace App\Models;

use App\Enums\RfqInviteStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryRfqInvite extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'procurement_id',
        'rab_snapshot_id',
        'vendor_name',
        'vendor_email',
        'vendor_phone',
        'token_hash',
        'token_encrypted',
        'status',
        'expires_at',
        'viewed_at',
        'submitted_at',
        'quoted_rows_json',
        'quoted_total',
        'vendor_notes',
        'attachment_path',
        'is_winner',
        'created_by',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'token_hash',
        'token_encrypted',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'token_encrypted' => 'encrypted',
        'expires_at' => 'datetime',
        'viewed_at' => 'datetime',
        'submitted_at' => 'datetime',
        'quoted_rows_json' => 'array',
        'quoted_total' => 'decimal:2',
        'is_winner' => 'boolean',
    ];

    public function procurement(): BelongsTo
    {
        return $this->belongsTo(InventoryProcurement::class, 'procurement_id');
    }

    public function rabSnapshot(): BelongsTo
    {
        return $this->belongsTo(InventoryRabSnapshot::class, 'rab_snapshot_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusEnum(): ?RfqInviteStatus
    {
        return RfqInviteStatus::tryFrom((string) $this->status);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->statusEnum()?->label() ?? ucfirst((string) $this->status);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return $this->statusEnum()?->badgeClass()
            ?? 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isOpenForSubmission(): bool
    {
        if ($this->isExpired() || $this->status === RfqInviteStatus::Closed->value || $this->status === RfqInviteStatus::Awarded->value) {
            return false;
        }

        return $this->statusEnum()?->isEditableByVendor() ?? false;
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public function publicUrl(): ?string
    {
        if (! $this->token_encrypted) {
            return null;
        }

        return route('rfq.show', ['token' => $this->token_encrypted]);
    }
}
