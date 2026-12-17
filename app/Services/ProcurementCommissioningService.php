<?php

namespace App\Services;

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\NotificationCategory;
use App\Enums\NotificationSeverity;
use App\Enums\ProcurementDocType;
use App\Enums\ProcurementStatus;
use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\InventoryProcurement;
use App\Models\InventoryProcurementDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcurementCommissioningService
{
    public function __construct(
        public AssetStateService $assetState,
        public NotificationService $notifications,
    ) {}

    /**
     * Record partial or full unit delivery, mint InventoryItems, retire replaced assets, and generate a BAST document.
     *
     * @param  array<int|string, array{receive_qty?: int|string, serial_numbers?: list<string>|string|null}>  $deliveries
     * @return array{
     *     items_commissioned: int,
     *     new_items: list<InventoryItem>,
     *     bast_document: InventoryProcurementDocument
     * }
     */
    public function recordDeliveryAndCommission(
        InventoryProcurement $procurement,
        array $deliveries,
        User $actor,
        ?string $bastNotes = null
    ): array {
        if ($procurement->statusEnum()?->isTerminal()) {
            throw ValidationException::withMessages([
                'status' => 'Pengadaan yang sudah selesai atau dibatalkan tidak dapat menerima barang lagi.',
            ]);
        }

        $result = DB::transaction(function () use ($procurement, $deliveries, $actor, $bastNotes): array {
            /** @var InventoryProcurement $lockedProcurement */
            $lockedProcurement = InventoryProcurement::whereKey($procurement->id)
                ->lockForUpdate()
                ->firstOrFail();

            $procItems = $lockedProcurement->items()
                ->with(['sourceItem', 'targetLocation'])
                ->lockForUpdate()
                ->get();

            $newItems = [];
            $bastRows = [];
            $commissionedCount = 0;

            foreach ($procItems as $procItem) {
                $entry = $deliveries[$procItem->id] ?? $deliveries[(string) $procItem->id] ?? null;
                if (! is_array($entry)) {
                    continue;
                }

                $receiveQty = (int) ($entry['receive_qty'] ?? 0);
                if ($receiveQty <= 0) {
                    continue;
                }

                $remaining = $procItem->remainingQuantity();
                if ($procItem->status === 'commissioned' || $remaining === 0) {
                    throw ValidationException::withMessages([
                        "deliveries.{$procItem->id}.receive_qty" => "Item '{$procItem->item_name}' sudah teregistrasi seluruhnya.",
                    ]);
                }

                if ($receiveQty > $remaining) {
                    throw ValidationException::withMessages([
                        "deliveries.{$procItem->id}.receive_qty" => "Jumlah terima ({$receiveQty}) melebihi sisa item '{$procItem->item_name}' ({$remaining}).",
                    ]);
                }

                $serials = $this->normalizeSerialNumbers($entry['serial_numbers'] ?? null);
                $targetLocId = $procItem->target_location_id ?? $lockedProcurement->campus_location_id;

                $mintedForRow = [];
                for ($i = 0; $i < $receiveQty; $i++) {
                    $serial = $serials[$i] ?? null;
                    $itemName = $procItem->quantity > 1
                        ? "{$procItem->item_name} #".($procItem->received_quantity + $i + 1)
                        : $procItem->item_name;

                    $minted = $this->assetState->registerItem(
                        attributes: [
                            'name' => $itemName,
                            'category' => $procItem->category,
                            'asset_type' => $procItem->asset_type ?: 'physical',
                            'brand_model' => $procItem->brand_model,
                            'serial_number' => $serial,
                            'campus_location_id' => $targetLocId,
                            'condition' => InventoryCondition::Good->value,
                            'status' => $targetLocId ? InventoryStatus::InUse->value : InventoryStatus::Active->value,
                            'notes' => "Masuk melalui BAST Pengadaan {$lockedProcurement->procurement_code}.",
                        ],
                        notes: "Unit baru diterima & diregistrasikan melalui Pengadaan {$lockedProcurement->procurement_code}".($bastNotes ? " — {$bastNotes}" : ''),
                        userId: $actor->id,
                        procurementId: $lockedProcurement->id,
                        changeType: 'procurement',
                    );

                    $newItems[] = $minted;
                    $mintedForRow[] = $minted->asset_code;
                }

                $newReceived = (int) $procItem->received_quantity + $receiveQty;
                $isComplete = $newReceived >= (int) $procItem->quantity;

                $procItem->update([
                    'received_quantity' => $newReceived,
                    'target_item_id' => $procItem->target_item_id ?? $newItems[count($newItems) - count($mintedForRow)]?->id,
                    'status' => $isComplete ? 'commissioned' : 'partial',
                ]);

                if ($isComplete && $procItem->action_type === 'full_replacement' && $procItem->sourceItem) {
                    $firstMinted = InventoryItem::where('asset_code', $mintedForRow[0])->first();
                    if ($firstMinted) {
                        $this->assetState->retireReplacedItem(
                            sourceItem: $procItem->sourceItem,
                            replacementItem: $firstMinted,
                            procurementCode: $lockedProcurement->procurement_code,
                            userId: $actor->id,
                            procurementId: $lockedProcurement->id,
                        );
                    }
                }

                $commissionedCount += $receiveQty;
                $bastRows[] = [
                    'uraian' => $procItem->item_name,
                    'kategori' => $procItem->category,
                    'qty_diterima' => $receiveQty,
                    'total_diterima' => $newReceived,
                    'qty_rencana' => (int) $procItem->quantity,
                    'kode_aset_terbit' => implode(', ', $mintedForRow),
                    'lokasi' => $procItem->targetLocation?->name ?? $lockedProcurement->campusLocation?->name ?? '-',
                ];
            }

            if ($commissionedCount === 0) {
                throw ValidationException::withMessages([
                    'deliveries' => 'Isi minimal satu item dengan jumlah penerimaan lebih dari 0.',
                ]);
            }

            $allDone = $lockedProcurement->items()->where('status', '!=', 'commissioned')->doesntExist();
            $lockedProcurement->update([
                'status' => $allDone ? ProcurementStatus::Completed->value : ProcurementStatus::Handover->value,
            ]);

            $bastVersion = ((int) $lockedProcurement->documents()
                ->where('doc_type', ProcurementDocType::Bast->value)
                ->max('version')) + 1;

            $bastDocument = InventoryProcurementDocument::create([
                'procurement_id' => $lockedProcurement->id,
                'doc_type' => ProcurementDocType::Bast->value,
                'title' => "BAST #{$bastVersion} — {$lockedProcurement->procurement_code}",
                'version' => $bastVersion,
                'schema_json' => [
                    'columns' => [
                        ['key' => 'uraian', 'label' => 'Uraian Unit / Perangkat', 'type' => 'text', 'public_visible' => true],
                        ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'text', 'public_visible' => true],
                        ['key' => 'qty_diterima', 'label' => 'Qty Diterima (Tahap Ini)', 'type' => 'number', 'public_visible' => true],
                        ['key' => 'total_diterima', 'label' => 'Akumulasi', 'type' => 'number', 'public_visible' => true],
                        ['key' => 'qty_rencana', 'label' => 'Target', 'type' => 'number', 'public_visible' => true],
                        ['key' => 'kode_aset_terbit', 'label' => 'Kode Aset INV-PUTI', 'type' => 'text', 'public_visible' => true],
                        ['key' => 'lokasi', 'label' => 'Lokasi Penempatan', 'type' => 'text', 'public_visible' => true],
                    ],
                ],
                'rows_json' => $bastRows,
                'summary_rules_json' => [],
                'computed_totals_json' => ['total_unit_tahap_ini' => $commissionedCount],
                'meta_json' => [
                    'receiver_name' => $actor->name,
                    'received_at' => now()->toIso8601String(),
                    'notes' => $bastNotes,
                    'is_final_bast' => $allDone,
                ],
                'created_by' => $actor->id,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'procurement.commissioned',
                'model_type' => InventoryProcurement::class,
                'model_id' => $lockedProcurement->id,
                'new_values' => [
                    'procurement_code' => $lockedProcurement->procurement_code,
                    'items_commissioned' => $commissionedCount,
                    'bast_version' => $bastVersion,
                    'completed' => $allDone,
                ],
                'created_at' => now(),
            ]);

            return [
                'items_commissioned' => $commissionedCount,
                'new_items' => $newItems,
                'bast_document' => $bastDocument,
            ];
        });

        $recipients = User::role('unit-head')->where('is_active', true)->get();
        if ($procurement->pic) {
            $recipients->push($procurement->pic);
        }

        $this->notifications->sendToUsers(
            users: $recipients,
            category: NotificationCategory::Procurement,
            severity: NotificationSeverity::Info,
            title: "BAST Penerimaan Aset: {$procurement->procurement_code}",
            body: "{$result['items_commissioned']} unit baru telah diterima dan didaftarkan ke Inventaris oleh {$actor->name}.",
            url: route('inventory.procurements.show', $procurement, false),
            actionLabel: 'Lihat BAST',
            dedupeKey: "bast-commissioned-{$procurement->id}-{$result['bast_document']->id}",
            cooldownHours: 0,
        );

        return $result;
    }

    /**
     * @return list<string>
     */
    private function normalizeSerialNumbers(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(array_map(static fn ($v): string => trim((string) $v), $raw), static fn (string $v): bool => $v !== ''));
        }

        if (is_string($raw) && trim($raw) !== '') {
            $parts = preg_split('/[\r\n,;]+/', $raw) ?: [];

            return array_values(array_filter(array_map('trim', $parts), static fn (string $v): bool => $v !== ''));
        }

        return [];
    }
}
