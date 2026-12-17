<?php

namespace App\Services;

use App\Enums\InventoryStatus;
use App\Enums\NotificationCategory;
use App\Enums\NotificationSeverity;
use App\Enums\ProcurementDocType;
use App\Enums\ProcurementStatus;
use App\Enums\ProcurementType;
use App\Models\AuditLog;
use App\Models\BulkMaintenanceBatch;
use App\Models\InventoryDocumentTemplate;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenance;
use App\Models\InventoryProcurement;
use App\Models\InventoryProcurementDocument;
use App\Models\InventoryProcurementItem;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcurementEscalationService
{
    public function __construct(
        public NotificationService $notifications,
    ) {}

    /**
     * Ensure none of the referenced source items are already claimed by another open procurement.
     *
     * @param  list<int>  $sourceItemIds
     */
    public function assertSourceItemsUnlocked(array $sourceItemIds, ?int $ignoreProcurementId = null): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $sourceItemIds))));
        if ($ids === []) {
            return;
        }

        $query = InventoryProcurementItem::query()
            ->whereIn('source_item_id', $ids)
            ->where('status', '!=', 'canceled')
            ->whereHas('procurement', static function ($q) use ($ignoreProcurementId): void {
                $q->whereIn('status', ProcurementStatus::activeValues());
                if ($ignoreProcurementId !== null) {
                    $q->where('id', '!=', $ignoreProcurementId);
                }
            })
            ->with(['sourceItem:id,asset_code,name', 'procurement:id,procurement_code']);

        $conflict = $query->first();
        if ($conflict) {
            $assetLabel = $conflict->sourceItem?->asset_code ?? "#{$conflict->source_item_id}";
            $procCode = $conflict->procurement?->procurement_code ?? 'pengadaan aktif lain';

            throw ValidationException::withMessages([
                'source_item_id' => "Aset {$assetLabel} sudah dikunci oleh pengadaan aktif {$procCode}.",
            ]);
        }
    }

    /**
     * Escalate assets marked needs_procurement from a Ticket into a Procurement project.
     */
    public function escalateFromTicket(Ticket $ticket, ?User $actor = null): InventoryProcurement
    {
        return DB::transaction(function () use ($ticket, $actor): InventoryProcurement {
            $existing = InventoryProcurement::query()
                ->where('source_ticket_id', $ticket->id)
                ->whereIn('status', ProcurementStatus::activeValues())
                ->first();

            if ($existing) {
                return $existing;
            }

            $linked = $ticket->linkedInventoryItems();
            $candidateItems = $linked->filter(static function (InventoryItem $item): bool {
                $action = $item->pivot?->resolution_action;

                return $action === 'needs_procurement'
                    || $item->status === InventoryStatus::NeedsProcurement->value;
            })->values();

            if ($candidateItems->isEmpty()) {
                $candidateItems = $linked->values();
            }

            if ($candidateItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'ticket' => 'Tidak ada aset tertaut pada tiket ini yang dapat dieskalasi ke pengadaan.',
                ]);
            }

            $sourceIds = $candidateItems->pluck('id')->all();
            InventoryItem::whereIn('id', $sourceIds)->lockForUpdate()->get();
            $this->assertSourceItemsUnlocked($sourceIds);

            $firstItem = $candidateItems->first();
            $picId = $actor?->id ?? $ticket->assigned_to ?? $ticket->user_id;

            $procurement = InventoryProcurement::create([
                'procurement_code' => InventoryProcurement::generateProcurementCode(),
                'title' => "Pengadaan Pengganti Tiket #{$ticket->ticket_number}: {$ticket->title}",
                'type' => ProcurementType::ReplacementFullChange->value,
                'status' => ProcurementStatus::Draft->value,
                'source_ticket_id' => $ticket->id,
                'campus_location_id' => $firstItem?->campus_location_id ?? $firstItem?->building_id,
                'pic_user_id' => $picId,
                'created_by' => $actor?->id ?? $picId,
                'notes' => "Dieskalasi otomatis dari Tiket #{$ticket->ticket_number}.",
            ]);

            foreach ($candidateItems as $item) {
                $procurement->items()->create([
                    'action_type' => 'full_replacement',
                    'source_item_id' => $item->id,
                    'category' => $item->category,
                    'asset_type' => $item->asset_type ?: 'physical',
                    'item_name' => $item->name,
                    'brand_model' => $item->brand_model,
                    'quantity' => 1,
                    'unit_estimate' => 0,
                    'target_location_id' => $item->campus_location_id ?? $item->floor_id ?? $item->building_id,
                    'status' => 'planned',
                    'notes' => "Pengganti aset {$item->asset_code} ({$item->name}).",
                ]);
            }

            $this->seedStarterDocuments($procurement, $actor?->id);
            $this->logAndNotifyEscalation($procurement, $actor, "Tiket #{$ticket->ticket_number}");

            return $procurement->fresh(['items', 'documents']);
        });
    }

    /**
     * Escalate damaged / failed assets from a BulkMaintenanceBatch into a Procurement project.
     */
    public function escalateFromBulkBatch(BulkMaintenanceBatch $batch, ?User $actor = null): InventoryProcurement
    {
        return DB::transaction(function () use ($batch, $actor): InventoryProcurement {
            if ($batch->escalated_to_procurement_id) {
                $existing = InventoryProcurement::find($batch->escalated_to_procurement_id);
                if ($existing && ! $existing->statusEnum()?->isTerminal()) {
                    return $existing;
                }
            }

            $failedMaintenances = $batch->maintenances()
                ->with('inventoryItem')
                ->where(static function ($q): void {
                    $q->where('status', 'failed')
                        ->orWhere('result_condition', 'damaged');
                })
                ->get();

            $candidateMaintenances = $failedMaintenances->filter(
                static fn (InventoryMaintenance $m): bool => $m->inventoryItem !== null
            )->values();

            if ($candidateMaintenances->isEmpty()) {
                throw ValidationException::withMessages([
                    'batch' => 'Tidak ada aset rusak/gagal perbaikan pada batch ini untuk dieskalasi ke pengadaan.',
                ]);
            }

            $sourceIds = $candidateMaintenances->pluck('inventory_item_id')->unique()->values()->all();
            InventoryItem::whereIn('id', $sourceIds)->lockForUpdate()->get();
            $this->assertSourceItemsUnlocked($sourceIds);

            $picId = $actor?->id ?? $batch->performed_by;
            $procurement = InventoryProcurement::create([
                'procurement_code' => InventoryProcurement::generateProcurementCode(),
                'title' => "Penggantian Aset Rusak Batch {$batch->batch_code}: {$batch->title}",
                'type' => ProcurementType::ReplacementFullChange->value,
                'status' => ProcurementStatus::Draft->value,
                'source_bulk_batch_id' => $batch->id,
                'campus_location_id' => $batch->campus_location_id,
                'pic_user_id' => $picId,
                'created_by' => $actor?->id ?? $picId,
                'notes' => "Dieskalasi dari Bulk Maintenance {$batch->batch_code}.",
            ]);

            foreach ($candidateMaintenances as $mnt) {
                $item = $mnt->inventoryItem;
                if (! $item) {
                    continue;
                }

                $procurement->items()->create([
                    'action_type' => 'full_replacement',
                    'source_item_id' => $item->id,
                    'category' => $item->category,
                    'asset_type' => $item->asset_type ?: 'physical',
                    'item_name' => $item->name,
                    'brand_model' => $item->brand_model,
                    'quantity' => 1,
                    'unit_estimate' => 0,
                    'target_location_id' => $item->campus_location_id ?? $item->floor_id ?? $item->building_id ?? $batch->campus_location_id,
                    'status' => 'planned',
                    'notes' => $mnt->action_notes ?: "Eskalasi kerusakan dari maintenance {$mnt->maintenance_code}.",
                ]);

                $mnt->update(['escalated_to_procurement_id' => $procurement->id]);
            }

            $batch->update(['escalated_to_procurement_id' => $procurement->id]);
            $this->seedStarterDocuments($procurement, $actor?->id);
            $this->logAndNotifyEscalation($procurement, $actor, "Batch {$batch->batch_code}");

            return $procurement->fresh(['items', 'documents']);
        });
    }

    /**
     * Create initial empty Tech Spec and RAB drafts so procurement planning is immediately structured.
     */
    public function seedStarterDocuments(InventoryProcurement $procurement, ?int $userId = null): void
    {
        $items = $procurement->items()->get();

        $rabRows = $items->map(fn (InventoryProcurementItem $item): array => $this->buildRabRow($item))->values()->all();
        $rabSchema = InventoryDocumentTemplate::defaultRabSchema();
        $engine = app(RabFormulaEngine::class);
        $evaluated = $engine->evaluateDocument($rabSchema, $rabRows, $rabSchema['summary_rules'] ?? []);

        InventoryProcurementDocument::create([
            'procurement_id' => $procurement->id,
            'doc_type' => ProcurementDocType::Rab->value,
            'title' => "RAB {$procurement->procurement_code}",
            'version' => 1,
            'schema_json' => $rabSchema,
            'rows_json' => $evaluated['rows'],
            'summary_rules_json' => $rabSchema['summary_rules'] ?? [],
            'computed_totals_json' => $evaluated['computed_totals'],
            'created_by' => $userId,
        ]);

        $techRows = $items->map(fn (InventoryProcurementItem $item): array => $this->buildTechSpecRow($item))->values()->all();
        $techSchema = InventoryDocumentTemplate::defaultTechSpecSchema();
        InventoryProcurementDocument::create([
            'procurement_id' => $procurement->id,
            'doc_type' => ProcurementDocType::TechSpec->value,
            'title' => "Spesifikasi Teknis {$procurement->procurement_code}",
            'version' => 1,
            'schema_json' => $techSchema,
            'rows_json' => $techRows,
            'summary_rules_json' => [],
            'computed_totals_json' => [],
            'created_by' => $userId,
        ]);
    }

    /**
     * Append a newly added procurement item to the active draft RAB and Tech Spec documents during planning.
     */
    public function appendItemToDraftDocuments(InventoryProcurement $procurement, InventoryProcurementItem $item, ?int $userId = null): void
    {
        if (! in_array($procurement->status, [ProcurementStatus::Draft->value, ProcurementStatus::SpecReview->value], true)) {
            return;
        }

        $rabDoc = $procurement->documents()
            ->where('doc_type', ProcurementDocType::Rab->value)
            ->latest('id')
            ->first();

        if ($rabDoc) {
            $schema = $rabDoc->schema_json ?? InventoryDocumentTemplate::defaultRabSchema();
            $summaryRules = $rabDoc->summary_rules_json ?? ($schema['summary_rules'] ?? []);
            $rows = array_values(is_array($rabDoc->rows_json) ? $rabDoc->rows_json : []);
            $rows[] = $this->buildRabRow($item);

            $evaluated = app(RabFormulaEngine::class)->evaluateDocument($schema, $rows, $summaryRules);
            $rabDoc->update([
                'rows_json' => $evaluated['rows'],
                'computed_totals_json' => $evaluated['computed_totals'],
            ]);
        } else {
            $this->seedStarterDocuments($procurement, $userId);

            return;
        }

        $techDoc = $procurement->documents()
            ->where('doc_type', ProcurementDocType::TechSpec->value)
            ->latest('id')
            ->first();

        if ($techDoc) {
            $techRows = array_values(is_array($techDoc->rows_json) ? $techDoc->rows_json : []);
            $techRows[] = $this->buildTechSpecRow($item);
            $techDoc->update(['rows_json' => $techRows]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRabRow(InventoryProcurementItem $item): array
    {
        return [
            'uraian' => $item->item_name,
            'spesifikasi' => $item->brand_model ?: $item->category,
            'qty' => (int) $item->quantity,
            'satuan' => 'Unit',
            'harga_satuan_modal' => (float) $item->unit_estimate,
            'markup_pct' => 0,
            'harga_satuan_jual' => (float) $item->unit_estimate,
            'subtotal_internal' => (float) $item->unit_estimate * (int) $item->quantity,
            'reference_url' => $item->safe_reference_url,
            'reference_image_path' => $item->reference_image_path,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildTechSpecRow(InventoryProcurementItem $item): array
    {
        return [
            'parameter' => $item->item_name,
            'nilai_minimum' => $item->brand_model ?: 'Sesuai standar PuTI',
            'referensi_standar' => $item->category,
        ];
    }

    private function logAndNotifyEscalation(InventoryProcurement $procurement, ?User $actor, string $sourceLabel): void
    {
        AuditLog::create([
            'user_id' => $actor?->id ?? $procurement->pic_user_id,
            'action' => 'procurement.escalated',
            'model_type' => InventoryProcurement::class,
            'model_id' => $procurement->id,
            'new_values' => [
                'procurement_code' => $procurement->procurement_code,
                'source' => $sourceLabel,
            ],
            'created_at' => now(),
        ]);

        $recipients = User::role('unit-head')->where('is_active', true)->get();
        if ($procurement->pic) {
            $recipients->push($procurement->pic);
        }

        $this->notifications->sendToUsers(
            users: $recipients,
            category: NotificationCategory::Procurement,
            severity: NotificationSeverity::Warning,
            title: "Eskalasi Pengadaan Baru: {$procurement->procurement_code}",
            body: "{$sourceLabel} dieskalasi menjadi proyek pengadaan '{$procurement->title}'.",
            url: route('inventory.procurements.show', $procurement, false),
            actionLabel: 'Buka Pengadaan',
            dedupeKey: "proc-escalated-{$procurement->id}",
        );
    }
}
