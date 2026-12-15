<?php

namespace App\Services;

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\MaintenanceCycle;
use App\Enums\MaintenanceStatus;
use App\Enums\TicketAssetResolution;
use App\Enums\TicketStatus;
use App\Models\BulkMaintenanceBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenance;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InventorySyncService
{
    public function __construct(
        public TicketAssignmentService $assignmentService,
        public ?MaintenanceReminderService $maintenanceReminder = null,
    ) {}

    /**
     * Synchronize all linked InventoryItems and InventoryMaintenance logs when a Ticket changes.
     *
     * @param  array<int, array{action: string, replacement_inventory_item_id?: ?int, note?: ?string}>  $assetOutcomes
     * @return list<string>
     */
    public function syncFromTicket(
        Ticket $ticket,
        ?User $actor = null,
        ?string $note = null,
        array $assetOutcomes = []
    ): array {
        $items = $ticket->linkedInventoryItems();
        if ($items->isEmpty()) {
            return [];
        }

        $summaries = [];
        foreach ($items as $item) {
            $summary = $this->syncSingleAssetFromTicket(
                $ticket,
                $item,
                $actor,
                $note,
                $assetOutcomes[$item->id] ?? null
            );

            if ($summary !== null) {
                $summaries[] = $summary;
            }
        }

        return $summaries;
    }

    /**
     * Update a single linked asset back to maintenance/in-progress mid-ticket.
     */
    public function markAssetInProgress(
        Ticket $ticket,
        InventoryItem $item,
        ?User $actor = null,
        ?string $note = null
    ): string {
        $now = now();
        $performerId = $actor?->id ?? $ticket->assigned_to ?? $ticket->user_id;

        $oldState = [
            'location' => $item->display_location,
            'status' => $item->status,
            'condition' => $item->condition,
        ];

        $pivotRow = DB::table('ticket_inventory_item')
            ->where('ticket_id', $ticket->id)
            ->where('inventory_item_id', $item->id)
            ->first();

        if ($pivotRow) {
            $pivotUpdates = [
                'resolution_action' => null,
                'replacement_inventory_item_id' => null,
                'resolution_note' => $note,
                'updated_at' => $now,
            ];
            if ($pivotRow->previous_status === null && $item->status !== InventoryStatus::Maintenance->value) {
                $pivotUpdates['previous_status'] = $item->status;
            }
            DB::table('ticket_inventory_item')->where('id', $pivotRow->id)->update($pivotUpdates);
        }

        $item->update([
            'condition' => InventoryCondition::Maintenance->value,
            'status' => InventoryStatus::Maintenance->value,
        ]);
        $item->recordHistory(
            changeType: 'ticket_sync',
            oldState: $oldState,
            notes: "Aset ditandai Dalam Perbaikan pada Tiket #{$ticket->ticket_number}: ".($note ?: 'Sedang diperiksa teknisi.'),
            userId: $performerId
        );

        $maintenance = InventoryMaintenance::where('ticket_id', $ticket->id)
            ->where('inventory_item_id', $item->id)
            ->latest('id')
            ->first();

        if (! $maintenance) {
            InventoryMaintenance::create([
                'maintenance_code' => InventoryMaintenance::generateMaintenanceCode(),
                'inventory_item_id' => $item->id,
                'ticket_id' => $ticket->id,
                'type' => 'corrective',
                'status' => MaintenanceStatus::InProgress->value,
                'performed_by' => $performerId,
                'title' => "Perbaikan Tiket #{$ticket->ticket_number}: {$ticket->title}",
                'action_notes' => $note,
                'started_at' => $now,
            ]);
        } else {
            $maintenance->update([
                'status' => MaintenanceStatus::InProgress->value,
                'performed_by' => $performerId,
                'action_notes' => $note ?: $maintenance->action_notes,
                'completed_at' => null,
            ]);
        }

        return "{$item->asset_code} ({$item->name}): Dalam Perbaikan";
    }

    /**
     * Apply a specific resolution outcome to a single linked asset (usable mid-ticket or at closure).
     */
    public function applyAssetResolution(
        Ticket $ticket,
        InventoryItem $item,
        TicketAssetResolution $resolution,
        ?User $actor = null,
        ?int $replacementId = null,
        ?string $note = null
    ): string {
        $now = now();
        $performerId = $actor?->id ?? $ticket->assigned_to ?? $ticket->user_id;

        $oldState = [
            'location' => $item->display_location,
            'status' => $item->status,
            'condition' => $item->condition,
        ];

        $pivotRow = DB::table('ticket_inventory_item')
            ->where('ticket_id', $ticket->id)
            ->where('inventory_item_id', $item->id)
            ->first();

        if ($pivotRow && $pivotRow->previous_status === null && $item->status !== InventoryStatus::Maintenance->value) {
            DB::table('ticket_inventory_item')
                ->where('id', $pivotRow->id)
                ->update(['previous_status' => $item->status, 'updated_at' => $now]);
            $pivotRow->previous_status = $item->status;
        }

        $maintenance = InventoryMaintenance::where('ticket_id', $ticket->id)
            ->where('inventory_item_id', $item->id)
            ->latest('id')
            ->first();

        $assetNote = $note ?: $ticket->status_note;
        $restoredStatus = $this->resolveRestoredStatus($item, $pivotRow?->previous_status);

        if ($resolution === TicketAssetResolution::Repaired) {
            $item->update([
                'condition' => InventoryCondition::Good->value,
                'status' => $restoredStatus,
                'last_maintained_at' => $now,
            ]);
            $item->recordHistory(
                changeType: 'ticket_sync',
                oldState: $oldState,
                notes: 'Kondisi aset pulih ke Normal: '.($assetNote ?? 'Kendala berhasil diperbaiki.'),
                userId: $performerId
            );

            $this->upsertTerminalMaintenance(
                $maintenance,
                $ticket,
                $item,
                MaintenanceStatus::Completed,
                InventoryCondition::Good,
                $performerId,
                $assetNote ?? 'Kendala pada aset berhasil diperbaiki.',
                $now
            );

            $this->updatePivotResolution($ticket->id, $item->id, $resolution->value, null, $assetNote, $now);

            return "{$item->asset_code} ({$item->name}): Diperbaiki — {$item->status_label}";
        }

        if ($resolution === TicketAssetResolution::Replaced) {
            $resolvedReplacementId = $replacementId ?: (int) ($pivotRow?->replacement_inventory_item_id ?? 0);
            $replacement = InventoryItem::findOrFail($resolvedReplacementId);

            // Idempotent guard: if this exact replacement was already applied mid-ticket, avoid double mutation
            $alreadyReplacedBySame = $pivotRow?->resolution_action === TicketAssetResolution::Replaced->value
                && (int) ($pivotRow?->replacement_inventory_item_id ?? 0) === $replacement->id;

            if ($alreadyReplacedBySame) {
                return "{$item->asset_code} ({$item->name}): Rusak — diganti oleh {$replacement->asset_code} ({$replacement->name})";
            }

            $oldLocationIds = [
                'building_id' => $item->building_id,
                'floor_id' => $item->floor_id,
                'campus_location_id' => $item->campus_location_id,
                'location_detail' => $item->location_detail,
            ];

            $item->update([
                'condition' => InventoryCondition::Damaged->value,
                'status' => InventoryStatus::Retired->value,
            ]);
            $item->recordHistory(
                changeType: 'ticket_sync',
                oldState: $oldState,
                notes: "Aset rusak pada Tiket #{$ticket->ticket_number} dan diganti dengan {$replacement->asset_code} ({$replacement->name}).",
                userId: $performerId
            );

            $this->upsertTerminalMaintenance(
                $maintenance,
                $ticket,
                $item,
                MaintenanceStatus::Failed,
                InventoryCondition::Damaged,
                $performerId,
                $assetNote ?? "Diganti oleh aset {$replacement->asset_code} ({$replacement->name}).",
                $now
            );

            $this->updatePivotResolution($ticket->id, $item->id, $resolution->value, $replacement->id, $assetNote, $now);

            $repOldState = [
                'location' => $replacement->display_location,
                'status' => $replacement->status,
                'condition' => $replacement->condition,
            ];

            $replacementUpdates = [
                'condition' => InventoryCondition::Good->value,
                'status' => InventoryStatus::InUse->value,
            ];
            if (! empty(array_filter($oldLocationIds, static fn ($val): bool => $val !== null && $val !== ''))) {
                $replacementUpdates = array_merge($replacementUpdates, $oldLocationIds);
            }

            $replacement->update($replacementUpdates);
            $replacement->load(['building', 'floor', 'campusLocation']);
            $replacement->recordHistory(
                changeType: 'mutation',
                oldState: $repOldState,
                notes: "Dipasang sebagai pengganti aset rusak {$item->asset_code} ({$item->name}) melalui Tiket #{$ticket->ticket_number}.",
                userId: $performerId
            );

            return "{$item->asset_code} ({$item->name}): Rusak — diganti oleh {$replacement->asset_code} ({$replacement->name})";
        }

        if ($resolution === TicketAssetResolution::NeedsProcurement) {
            $item->update([
                'condition' => InventoryCondition::Damaged->value,
                'status' => InventoryStatus::NeedsProcurement->value,
            ]);
            $item->recordHistory(
                changeType: 'ticket_sync',
                oldState: $oldState,
                notes: 'Aset rusak dan memerlukan pengadaan / pembelian baru: '.($assetNote ?? 'Perlu pengadaan unit baru.'),
                userId: $performerId
            );

            $this->upsertTerminalMaintenance(
                $maintenance,
                $ticket,
                $item,
                MaintenanceStatus::Failed,
                InventoryCondition::Damaged,
                $performerId,
                $assetNote ?? 'Rusak — memerlukan pengadaan / pembelian unit baru.',
                $now
            );

            $this->updatePivotResolution($ticket->id, $item->id, $resolution->value, null, $assetNote, $now);

            return "{$item->asset_code} ({$item->name}): Rusak — Perlu Pengadaan / Beli Baru";
        }

        // TicketAssetResolution::Damaged
        $damagedStatus = $item->status === InventoryStatus::Maintenance->value
            ? $restoredStatus
            : $item->status;

        $item->update([
            'condition' => InventoryCondition::Damaged->value,
            'status' => $damagedStatus,
        ]);
        $item->recordHistory(
            changeType: 'ticket_sync',
            oldState: $oldState,
            notes: 'Aset ditandai Rusak/Bermasalah pada tiket: '.($assetNote ?? 'Perbaikan belum berhasil.'),
            userId: $performerId
        );

        $this->upsertTerminalMaintenance(
            $maintenance,
            $ticket,
            $item,
            MaintenanceStatus::Failed,
            InventoryCondition::Damaged,
            $performerId,
            $assetNote,
            $now
        );

        $this->updatePivotResolution($ticket->id, $item->id, $resolution->value, null, $assetNote, $now);

        return "{$item->asset_code} ({$item->name}): Rusak / Belum Diperbaiki";
    }

    /**
     * Synchronize a single linked InventoryItem and its InventoryMaintenance log for a Ticket.
     *
     * @param  array{action: string, replacement_inventory_item_id?: ?int, note?: ?string}|null  $outcome
     */
    private function syncSingleAssetFromTicket(
        Ticket $ticket,
        InventoryItem $item,
        ?User $actor = null,
        ?string $note = null,
        ?array $outcome = null
    ): ?string {
        $statusEnum = $ticket->statusEnum() ?? TicketStatus::Open;
        $now = now();
        $performerId = $actor?->id ?? $ticket->assigned_to ?? $ticket->user_id;

        $oldState = [
            'location' => $item->display_location,
            'status' => $item->status,
            'condition' => $item->condition,
        ];

        $pivotRow = DB::table('ticket_inventory_item')
            ->where('ticket_id', $ticket->id)
            ->where('inventory_item_id', $item->id)
            ->first();

        $maintenance = InventoryMaintenance::where('ticket_id', $ticket->id)
            ->where('inventory_item_id', $item->id)
            ->latest('id')
            ->first();

        if (in_array($statusEnum, [TicketStatus::InProgress, TicketStatus::Redirected], true)) {
            if ($pivotRow && in_array($pivotRow->resolution_action, [
                TicketAssetResolution::Repaired->value,
                TicketAssetResolution::Replaced->value,
                TicketAssetResolution::NeedsProcurement->value,
            ], true)) {
                return null;
            }

            if ($pivotRow) {
                $pivotUpdates = ['updated_at' => $now];
                if ($pivotRow->resolution_action === TicketAssetResolution::Damaged->value) {
                    $pivotUpdates['resolution_action'] = null;
                }
                if ($pivotRow->previous_status === null && $item->status !== InventoryStatus::Maintenance->value) {
                    $pivotUpdates['previous_status'] = $item->status;
                }
                if (count($pivotUpdates) > 1) {
                    DB::table('ticket_inventory_item')
                        ->where('id', $pivotRow->id)
                        ->update($pivotUpdates);
                }
            }

            $item->update([
                'condition' => InventoryCondition::Maintenance->value,
                'status' => InventoryStatus::Maintenance->value,
            ]);
            $item->recordHistory(
                changeType: 'ticket_sync',
                oldState: $oldState,
                notes: "Status tiket diubah menjadi {$statusEnum->label()}: ".($note ?? $ticket->status_note ?? 'Perbaikan sedang berlangsung.'),
                userId: $performerId
            );

            if (! $maintenance) {
                InventoryMaintenance::create([
                    'maintenance_code' => InventoryMaintenance::generateMaintenanceCode(),
                    'inventory_item_id' => $item->id,
                    'ticket_id' => $ticket->id,
                    'type' => 'corrective',
                    'status' => MaintenanceStatus::InProgress->value,
                    'performed_by' => $performerId,
                    'title' => "Perbaikan Tiket #{$ticket->ticket_number}: {$ticket->title}",
                    'action_notes' => $note ?? $ticket->status_note,
                    'started_at' => $now,
                ]);
            } else {
                $maintenance->update([
                    'inventory_item_id' => $item->id,
                    'status' => MaintenanceStatus::InProgress->value,
                    'performed_by' => $performerId,
                    'action_notes' => $note ?? $ticket->status_note ?? $maintenance->action_notes,
                    'completed_at' => null,
                ]);
            }

            return null;
        }

        if (in_array($statusEnum, [TicketStatus::Finished, TicketStatus::Failed], true)) {
            $defaultResolution = $statusEnum === TicketStatus::Finished
                ? TicketAssetResolution::Repaired
                : TicketAssetResolution::Damaged;

            if (isset($outcome['action'])) {
                $resolution = TicketAssetResolution::tryFrom((string) $outcome['action']) ?? $defaultResolution;
                $replacementId = isset($outcome['replacement_inventory_item_id']) ? (int) $outcome['replacement_inventory_item_id'] : null;
                $assetNote = $outcome['note'] ?? $note ?? $ticket->status_note;
            } elseif ($pivotRow?->resolution_action && ($saved = TicketAssetResolution::tryFrom((string) $pivotRow->resolution_action))) {
                $resolution = $saved;
                $replacementId = $pivotRow->replacement_inventory_item_id ? (int) $pivotRow->replacement_inventory_item_id : null;
                $assetNote = $pivotRow->resolution_note ?: ($note ?? $ticket->status_note);
            } else {
                $resolution = $defaultResolution;
                $replacementId = null;
                $assetNote = $note ?? $ticket->status_note;
            }

            return $this->applyAssetResolution(
                $ticket,
                $item,
                $resolution,
                $actor,
                $replacementId,
                $assetNote
            );
        }

        if ($statusEnum === TicketStatus::Canceled) {
            if ($maintenance) {
                $maintenance->update([
                    'status' => MaintenanceStatus::Canceled->value,
                    'action_notes' => $note ?? $ticket->status_note ?? $maintenance->action_notes,
                    'completed_at' => $now,
                ]);
            }

            $hasOtherActiveMaintenance = InventoryMaintenance::where('inventory_item_id', $item->id)
                ->where('status', MaintenanceStatus::InProgress->value)
                ->exists();

            if (! $hasOtherActiveMaintenance) {
                $updates = [];
                if ($item->condition === InventoryCondition::Maintenance->value) {
                    $updates['condition'] = InventoryCondition::Good->value;
                }
                if ($item->status === InventoryStatus::Maintenance->value) {
                    $updates['status'] = $this->resolveRestoredStatus($item, $pivotRow?->previous_status);
                }

                if ($updates !== []) {
                    $item->update($updates);
                    $item->recordHistory(
                        changeType: 'ticket_sync',
                        oldState: $oldState,
                        notes: 'Tiket dibatalkan. Kondisi dan status aset dikembalikan ke kondisi sebelumnya.',
                        userId: $performerId
                    );
                }
            }
        }

        return null;
    }

    private function resolveRestoredStatus(InventoryItem $item, ?string $previousStatus): string
    {
        $nonOperational = [
            InventoryStatus::Maintenance->value,
            InventoryStatus::Retired->value,
            InventoryStatus::NeedsProcurement->value,
        ];

        if ($previousStatus !== null && ! in_array($previousStatus, $nonOperational, true) && InventoryStatus::tryFrom($previousStatus) !== null) {
            return $previousStatus;
        }

        $hasPhysicalLocation = $item->building_id !== null
            || $item->campus_location_id !== null
            || ($item->location_detail !== null && trim($item->location_detail) !== '');

        return $hasPhysicalLocation ? InventoryStatus::InUse->value : InventoryStatus::Active->value;
    }

    private function upsertTerminalMaintenance(
        ?InventoryMaintenance $maintenance,
        Ticket $ticket,
        InventoryItem $item,
        MaintenanceStatus $status,
        InventoryCondition $resultCondition,
        ?int $performerId,
        ?string $actionNotes,
        Carbon $now
    ): void {
        if (! $maintenance) {
            InventoryMaintenance::create([
                'maintenance_code' => InventoryMaintenance::generateMaintenanceCode(),
                'inventory_item_id' => $item->id,
                'ticket_id' => $ticket->id,
                'type' => 'corrective',
                'status' => $status->value,
                'result_condition' => $resultCondition->value,
                'performed_by' => $performerId,
                'title' => "Perbaikan Tiket #{$ticket->ticket_number}: {$ticket->title}",
                'action_notes' => $actionNotes,
                'started_at' => $ticket->created_at ?? $now,
                'completed_at' => $now,
            ]);

            return;
        }

        $maintenance->update([
            'inventory_item_id' => $item->id,
            'status' => $status->value,
            'result_condition' => $resultCondition->value,
            'performed_by' => $performerId,
            'action_notes' => $actionNotes ?? $maintenance->action_notes,
            'completed_at' => $now,
        ]);
    }

    private function updatePivotResolution(
        int $ticketId,
        int $itemId,
        string $action,
        ?int $replacementId,
        ?string $note,
        Carbon $now
    ): void {
        DB::table('ticket_inventory_item')
            ->where('ticket_id', $ticketId)
            ->where('inventory_item_id', $itemId)
            ->update([
                'resolution_action' => $action,
                'replacement_inventory_item_id' => $replacementId,
                'resolution_note' => $note,
                'updated_at' => $now,
            ]);
    }

    /**
     * Cancel in-progress maintenances and restore condition/status for assets detached from a ticket.
     *
     * @param  list<int>  $detachedItemIds
     * @param  array<int, ?string>  $previousStatusesByItemId
     */
    public function detachAssetsFromTicket(
        Ticket $ticket,
        array $detachedItemIds,
        ?User $actor = null,
        array $previousStatusesByItemId = []
    ): void {
        if ($detachedItemIds === []) {
            return;
        }

        $now = now();
        $actorId = $actor?->id ?? $ticket->assigned_to ?? $ticket->user_id;

        foreach ($detachedItemIds as $itemId) {
            $item = InventoryItem::find($itemId);
            if (! $item) {
                continue;
            }

            $oldState = [
                'location' => $item->display_location,
                'status' => $item->status,
                'condition' => $item->condition,
            ];

            InventoryMaintenance::where('ticket_id', $ticket->id)
                ->where('inventory_item_id', $item->id)
                ->where('status', MaintenanceStatus::InProgress->value)
                ->update([
                    'status' => MaintenanceStatus::Canceled->value,
                    'action_notes' => 'Tautan aset dilepas dari tiket.',
                    'completed_at' => $now,
                ]);

            $hasOtherActiveMaintenance = InventoryMaintenance::where('inventory_item_id', $item->id)
                ->where('status', MaintenanceStatus::InProgress->value)
                ->exists();

            if (! $hasOtherActiveMaintenance) {
                $updates = [];
                if ($item->condition === InventoryCondition::Maintenance->value) {
                    $updates['condition'] = InventoryCondition::Good->value;
                }
                if ($item->status === InventoryStatus::Maintenance->value) {
                    $updates['status'] = $this->resolveRestoredStatus($item, $previousStatusesByItemId[$item->id] ?? null);
                }

                if ($updates !== []) {
                    $item->update($updates);
                    $item->recordHistory(
                        changeType: 'ticket_sync',
                        oldState: $oldState,
                        notes: "Tautan tiket #{$ticket->ticket_number} dilepas. Kondisi & status aset dipulihkan.",
                        userId: $actorId
                    );
                }
            }
        }
    }

    /**
     * Synchronize InventoryItem and optionally Ticket when an InventoryMaintenance record is saved.
     */
    public function syncFromMaintenance(
        InventoryMaintenance $maintenance,
        bool $autoResolveTicket = false,
        bool $spawnTicketOnDamage = false,
        ?User $actor = null
    ): ?Ticket {
        $item = $maintenance->inventoryItem;
        if (! $item) {
            return null;
        }

        $now = now();
        $statusEnum = $maintenance->statusEnum() ?? MaintenanceStatus::InProgress;
        $actorId = $actor?->id ?? $maintenance->performed_by;

        $oldState = [
            'location' => $item->display_location,
            'status' => $item->status,
            'condition' => $item->condition,
        ];

        if ($statusEnum === MaintenanceStatus::InProgress) {
            $item->update([
                'condition' => InventoryCondition::Maintenance->value,
            ]);
            $item->recordHistory(
                changeType: 'maintenance',
                oldState: $oldState,
                notes: "Aktivitas maintenance #{$maintenance->maintenance_code} ({$maintenance->title}) dimulai.",
                userId: $actorId
            );

            return null;
        }

        if (in_array($statusEnum, [MaintenanceStatus::Completed, MaintenanceStatus::Failed], true)) {
            $resultCondition = $maintenance->result_condition
                ?: ($statusEnum === MaintenanceStatus::Failed ? InventoryCondition::Damaged->value : InventoryCondition::Good->value);

            $itemUpdates = ['condition' => $resultCondition];
            if ($resultCondition === InventoryCondition::Good->value) {
                $itemUpdates['last_maintained_at'] = $now;
                $cycle = MaintenanceCycle::tryFrom((string) $item->maintenance_cycle);
                if ($cycle !== null) {
                    $itemUpdates['next_maintenance_date'] = $cycle->nextDate($now)->toDateString();
                }
            }
            $item->update($itemUpdates);

            $item->recordHistory(
                changeType: 'maintenance',
                oldState: $oldState,
                notes: "Maintenance #{$maintenance->maintenance_code} selesai dengan kondisi: {$maintenance->result_condition_label}. Catatan: ".($maintenance->action_notes ?? '-'),
                userId: $actorId
            );

            // Auto-resolve linked ticket only once all linked assets have completed maintenance
            if ($autoResolveTicket && $maintenance->ticket_id && $resultCondition === InventoryCondition::Good->value) {
                $ticket = Ticket::find($maintenance->ticket_id);
                if ($ticket && ! $ticket->isFinalStatus()) {
                    $linkedIds = $ticket->linkedInventoryItems()->pluck('id')->all();
                    $completedIds = InventoryMaintenance::where('ticket_id', $ticket->id)
                        ->where('status', MaintenanceStatus::Completed->value)
                        ->pluck('inventory_item_id')
                        ->unique()
                        ->all();
                    $remainingIds = array_values(array_diff($linkedIds, $completedIds));

                    if (count($remainingIds) > 0) {
                        $remainingCount = count($remainingIds);
                        TicketMessage::create([
                            'ticket_id' => $ticket->id,
                            'user_id' => $actor?->id ?? $maintenance->performed_by,
                            'sender_type' => 'system',
                            'message' => "**Sinkronisasi Inventaris:** Aset **{$item->asset_code} ({$item->name})** telah selesai diperbaiki pada Maintenance **#{$maintenance->maintenance_code}**. Masih menunggu penyelesaian **{$remainingCount} aset** lainnya pada tiket ini.",
                        ]);
                    } else {
                        $ticket->update([
                            'status' => TicketStatus::Finished->value,
                            'status_note' => $maintenance->action_notes ?? 'Diselesaikan melalui modul Maintenance Inventaris.',
                            'resolved_at' => $now,
                            'sla_paused_at' => null,
                        ]);

                        TicketMessage::create([
                            'ticket_id' => $ticket->id,
                            'user_id' => $actor?->id ?? $maintenance->performed_by,
                            'sender_type' => 'system',
                            'message' => "**Sinkronisasi Inventaris:** Seluruh aset tertaut termasuk **{$item->asset_code} ({$item->name})** telah selesai diperbaiki pada Maintenance **#{$maintenance->maintenance_code}**. Status tiket otomatis ditandai **Selesai**.",
                        ]);
                    }
                }
            }

            // Spawn corrective ticket if asset is found damaged and no ticket is linked yet
            if ($spawnTicketOnDamage && ! $maintenance->ticket_id && $resultCondition === InventoryCondition::Damaged->value) {
                $reporterId = $actor?->id ?? $maintenance->performed_by ?? User::query()->value('id');
                $teamPlan = $this->assignmentService->assignTeam('Fasilitas & Lab IT', 'Komputer Laboratorium / PC Kerja');
                $assigneeId = $teamPlan['pic']?->id ?? $reporterId;
                $autoMemberIds = collect($teamPlan['members'])->pluck('id')->all();

                $ticket = Ticket::create([
                    'ticket_number' => Ticket::generateTicketNumber(),
                    'user_id' => $reporterId,
                    'inventory_item_id' => $item->id,
                    'assigned_to' => $assigneeId,
                    'category' => 'Fasilitas & Lab IT',
                    'service_item' => 'Komputer Laboratorium / PC Kerja',
                    'authority' => 'local',
                    'scope' => 'internal_surabaya',
                    'status' => TicketStatus::Open->value,
                    'priority' => 'high',
                    'location' => $item->display_location,
                    'title' => "Tindak Lanjut Kerusakan Aset {$item->asset_code} ({$item->name})",
                    'description' => $maintenance->action_notes ?: "Ditemukan kerusakan pada aset {$item->name} ({$item->asset_code}) saat kegiatan maintenance #{$maintenance->maintenance_code}.",
                    'source_channel' => $maintenance->bulk_batch_id ? 'bulk_maintenance' : 'web',
                    'sla_due_at' => $now->copy()->addHours(12),
                ]);

                if (! empty($autoMemberIds)) {
                    $ticket->syncCollaborators($autoMemberIds, null);
                }

                TicketMessage::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $reporterId,
                    'sender_type' => 'system',
                    'message' => "**Tiket Otomatis dari Inventaris:** Dibuat dari hasil pengecekan maintenance **#{$maintenance->maintenance_code}** pada aset **{$item->asset_code} ({$item->name})**.",
                ]);

                $maintenance->update(['ticket_id' => $ticket->id]);

                return $ticket;
            }
        }

        return null;
    }

    /**
     * Complete a BulkMaintenanceBatch and process per-item outcomes.
     *
     * @param  array<int|string, array{result_condition?: string, action_notes?: string|null}>  $itemOutcomes
     * @return list<Ticket>
     */
    public function completeBulkBatch(
        BulkMaintenanceBatch $batch,
        array $itemOutcomes,
        bool $spawnTicketOnDamage = true,
        ?User $actor = null
    ): array {
        return DB::transaction(function () use ($batch, $itemOutcomes, $spawnTicketOnDamage, $actor): array {
            $now = now();
            $spawnedTickets = [];

            foreach ($batch->maintenances()->with('inventoryItem')->get() as $maintenance) {
                $outcome = $itemOutcomes[$maintenance->id] ?? $itemOutcomes[$maintenance->inventory_item_id] ?? [];
                $resultCondition = $outcome['result_condition'] ?? InventoryCondition::Good->value;
                $actionNotes = $outcome['action_notes'] ?? $maintenance->action_notes ?? $batch->notes;

                $status = $resultCondition === InventoryCondition::Damaged->value
                    ? MaintenanceStatus::Failed->value
                    : MaintenanceStatus::Completed->value;

                $maintenance->update([
                    'status' => $status,
                    'result_condition' => $resultCondition,
                    'action_notes' => $actionNotes,
                    'performed_by' => $actor?->id ?? $batch->performed_by,
                    'completed_at' => $now,
                ]);

                $spawned = $this->syncFromMaintenance(
                    $maintenance,
                    autoResolveTicket: true,
                    spawnTicketOnDamage: $spawnTicketOnDamage,
                    actor: $actor
                );

                if ($spawned) {
                    $spawnedTickets[] = $spawned;
                }
            }

            $batch->update([
                'status' => MaintenanceStatus::Completed->value,
                'completed_at' => $now,
                'performed_by' => $actor?->id ?? $batch->performed_by,
            ]);

            if ($batch->maintenance_schedule_id !== null && ($schedule = $batch->maintenanceSchedule)) {
                ($this->maintenanceReminder ?? app(MaintenanceReminderService::class))
                    ->markScheduleCompleted($schedule, $batch, $actor, $now);
            }

            return $spawnedTickets;
        });
    }
}
