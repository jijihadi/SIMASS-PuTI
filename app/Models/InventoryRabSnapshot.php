<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryRabSnapshot extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'procurement_id',
        'document_id',
        'version',
        'internal_payload_json',
        'public_payload_json',
        'created_by',
        'created_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'version' => 'integer',
        'internal_payload_json' => 'array',
        'public_payload_json' => 'array',
        'created_at' => 'datetime',
    ];

    public function procurement(): BelongsTo
    {
        return $this->belongsTo(InventoryProcurement::class, 'procurement_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(InventoryProcurementDocument::class, 'document_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function invites(): HasMany
    {
        return $this->hasMany(InventoryRfqInvite::class, 'rab_snapshot_id');
    }
}
