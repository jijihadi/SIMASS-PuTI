<?php

namespace App\Models;

use App\Enums\ProcurementDocType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryProcurementDocument extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'procurement_id',
        'template_id',
        'doc_type',
        'title',
        'version',
        'schema_json',
        'rows_json',
        'summary_rules_json',
        'computed_totals_json',
        'meta_json',
        'file_path',
        'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'version' => 'integer',
        'schema_json' => 'array',
        'rows_json' => 'array',
        'summary_rules_json' => 'array',
        'computed_totals_json' => 'array',
        'meta_json' => 'array',
    ];

    public function procurement(): BelongsTo
    {
        return $this->belongsTo(InventoryProcurement::class, 'procurement_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(InventoryDocumentTemplate::class, 'template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(InventoryRabSnapshot::class, 'document_id');
    }

    public function docTypeEnum(): ?ProcurementDocType
    {
        return ProcurementDocType::tryFrom((string) $this->doc_type);
    }

    public function getDocTypeLabelAttribute(): string
    {
        return $this->docTypeEnum()?->label() ?? ucfirst(str_replace('_', ' ', (string) $this->doc_type));
    }
}
