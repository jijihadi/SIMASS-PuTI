<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryProcurementItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'procurement_id',
        'action_type',
        'source_item_id',
        'target_item_id',
        'category',
        'asset_type',
        'item_name',
        'brand_model',
        'reference_url',
        'reference_image_path',
        'spec_payload_json',
        'quantity',
        'received_quantity',
        'unit_estimate',
        'target_location_id',
        'status',
        'notes',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'spec_payload_json' => 'array',
        'quantity' => 'integer',
        'received_quantity' => 'integer',
        'unit_estimate' => 'decimal:2',
    ];

    public function procurement(): BelongsTo
    {
        return $this->belongsTo(InventoryProcurement::class, 'procurement_id');
    }

    public function sourceItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'source_item_id');
    }

    public function targetItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'target_item_id');
    }

    public function targetLocation(): BelongsTo
    {
        return $this->belongsTo(CampusLocation::class, 'target_location_id');
    }

    public function remainingQuantity(): int
    {
        return max(0, (int) $this->quantity - (int) $this->received_quantity);
    }

    public function isFullyReceived(): bool
    {
        return (int) $this->received_quantity >= (int) $this->quantity;
    }

    public function getSafeReferenceUrlAttribute(): ?string
    {
        $url = trim((string) ($this->reference_url ?? ''));
        if ($url === '') {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : null;
    }

    public function getReferenceImageUrlAttribute(): ?string
    {
        $path = trim((string) ($this->reference_image_path ?? ''));
        if ($path === '') {
            return null;
        }

        return asset('storage/'.ltrim($path, '/'));
    }

    public function getActionTypeLabelAttribute(): string
    {
        return match ($this->action_type) {
            'full_replacement' => 'Penggantian Aset Lama',
            default => 'Pengadaan Unit Baru',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'planned' => 'Direncanakan',
            'ordered' => 'Dalam Pemesanan',
            'partial' => 'Diterima Sebagian',
            'received' => 'Diterima Lengkap',
            'commissioned' => 'Teregistrasi di Inventaris',
            'canceled' => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'planned' => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
            'ordered' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-900',
            'partial' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-900',
            'received', 'commissioned' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-900',
            'canceled' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-900',
            default => 'bg-gray-100 text-gray-700 border-gray-200',
        };
    }
}
