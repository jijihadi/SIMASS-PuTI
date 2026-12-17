<?php

namespace App\Models;

use App\Enums\ProcurementStatus;
use App\Enums\ProcurementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryProcurement extends Model
{
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'procurement_code',
        'title',
        'type',
        'status',
        'source_ticket_id',
        'source_bulk_batch_id',
        'campus_location_id',
        'pic_user_id',
        'created_by',
        'approved_by',
        'approved_at',
        'budget_ceiling',
        'notes',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'approved_at' => 'datetime',
        'budget_ceiling' => 'decimal:2',
    ];

    public function sourceTicket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'source_ticket_id');
    }

    public function sourceBulkBatch(): BelongsTo
    {
        return $this->belongsTo(BulkMaintenanceBatch::class, 'source_bulk_batch_id');
    }

    public function campusLocation(): BelongsTo
    {
        return $this->belongsTo(CampusLocation::class, 'campus_location_id');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryProcurementItem::class, 'procurement_id')->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(InventoryProcurementDocument::class, 'procurement_id')->orderBy('id');
    }

    public function rabSnapshots(): HasMany
    {
        return $this->hasMany(InventoryRabSnapshot::class, 'procurement_id')->orderByDesc('version');
    }

    public function rfqInvites(): HasMany
    {
        return $this->hasMany(InventoryRfqInvite::class, 'procurement_id')->orderByDesc('id');
    }

    public function typeEnum(): ?ProcurementType
    {
        return ProcurementType::tryFrom((string) $this->type);
    }

    public function statusEnum(): ?ProcurementStatus
    {
        return ProcurementStatus::tryFrom((string) $this->status);
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->typeEnum()?->label() ?? ucfirst(str_replace('_', ' ', (string) $this->type));
    }

    public function getTypeBadgeClassAttribute(): string
    {
        return $this->typeEnum()?->badgeClass()
            ?? 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700';
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->statusEnum()?->label() ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return $this->statusEnum()?->badgeClass()
            ?? 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700';
    }

    public function totalEstimatedAmount(): float
    {
        return (float) $this->items->sum(static fn (InventoryProcurementItem $item): float => ((float) $item->unit_estimate) * (int) $item->quantity);
    }

    public function latestRabDocument(): ?InventoryProcurementDocument
    {
        return $this->documents
            ->where('doc_type', 'rab')
            ->sortByDesc('id')
            ->first();
    }

    public function latestRabSnapshot(): ?InventoryRabSnapshot
    {
        return $this->rabSnapshots
            ->sortByDesc('version')
            ->first();
    }

    public static function generateProcurementCode(): string
    {
        $prefix = 'PGD-PUTI-'.now()->format('Y').'-';
        $latest = self::withTrashed()
            ->where('procurement_code', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->first();

        $number = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest->procurement_code, $matches)) {
            $number = ((int) $matches[1]) + 1;
        }

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $candidate = $prefix.str_pad((string) ($number + $attempt), 4, '0', STR_PAD_LEFT);
            if (! self::withTrashed()->where('procurement_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    }
}
