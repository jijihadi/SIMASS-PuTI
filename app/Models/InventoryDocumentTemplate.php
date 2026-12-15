<?php

namespace App\Models;

use App\Enums\ProcurementDocType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryDocumentTemplate extends Model
{
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'doc_type',
        'description',
        'schema_json',
        'default_summary_rules_json',
        'is_active',
        'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'schema_json' => 'array',
        'default_summary_rules_json' => 'array',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function docTypeEnum(): ?ProcurementDocType
    {
        return ProcurementDocType::tryFrom((string) $this->doc_type);
    }

    /**
     * Default RAB dynamic schema if no custom DB template is picked.
     *
     * @return array<string, mixed>
     */
    public static function defaultRabSchema(): array
    {
        return [
            'columns' => [
                ['key' => 'uraian', 'label' => 'Uraian Barang / Jasa', 'type' => 'text', 'public_visible' => true],
                ['key' => 'spesifikasi', 'label' => 'Spesifikasi Ringkas', 'type' => 'text', 'public_visible' => true],
                ['key' => 'qty', 'label' => 'Qty', 'type' => 'number', 'public_visible' => true],
                ['key' => 'satuan', 'label' => 'Satuan', 'type' => 'text', 'public_visible' => true],
                ['key' => 'harga_satuan_modal', 'label' => 'Harga Satuan Dasar (HPS)', 'type' => 'currency', 'public_visible' => false],
                ['key' => 'markup_pct', 'label' => 'Margin / Kontingensi (%)', 'type' => 'number', 'public_visible' => false],
                ['key' => 'harga_satuan_jual', 'label' => 'Harga Satuan Penawaran', 'type' => 'formula', 'formula' => 'ROUND(harga_satuan_modal * (1 + markup_pct / 100), 0)', 'public_visible' => false],
                ['key' => 'subtotal_internal', 'label' => 'Subtotal HPS', 'type' => 'formula', 'formula' => 'ROUND(qty * harga_satuan_jual, 0)', 'public_visible' => false],
                ['key' => 'harga_vendor', 'label' => 'Harga Satuan Vendor', 'type' => 'vendor_currency', 'public_visible' => true],
                ['key' => 'subtotal_vendor', 'label' => 'Subtotal Vendor', 'type' => 'vendor_formula', 'formula' => 'ROUND(qty * harga_vendor, 0)', 'public_visible' => true],
            ],
            'summary_rules' => [
                ['key' => 'dpp_internal', 'label' => 'Total DPP Internal (HPS)', 'formula' => 'SUM(subtotal_internal)', 'public_visible' => false],
                ['key' => 'ppn_internal', 'label' => 'PPN 11% Internal', 'formula' => 'ROUND(SUM(subtotal_internal) * 0.11, 0)', 'public_visible' => false],
                ['key' => 'grand_total_internal', 'label' => 'Grand Total HPS', 'formula' => 'ROUND(SUM(subtotal_internal) * 1.11, 0)', 'public_visible' => false],
            ],
        ];
    }

    /**
     * Default Technical Specification table schema.
     *
     * @return array<string, mixed>
     */
    public static function defaultTechSpecSchema(): array
    {
        return [
            'columns' => [
                ['key' => 'parameter', 'label' => 'Parameter Teknis', 'type' => 'text', 'public_visible' => true],
                ['key' => 'nilai_minimum', 'label' => 'Kebutuhan Minimum', 'type' => 'text', 'public_visible' => true],
                ['key' => 'referensi_standar', 'label' => 'Standar / Keterangan', 'type' => 'text', 'public_visible' => true],
            ],
            'summary_rules' => [],
        ];
    }
}
