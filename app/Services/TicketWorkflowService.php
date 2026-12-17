<?php

namespace App\Services;

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\TicketAssetResolution;
use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TicketSlaLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketWorkflowService
{
    public function __construct(
        public InventorySyncService $inventorySync,
    ) {}

    /**
     * Validate and normalize per-asset resolution outcomes attached to a ticket closure.
     *
     * @param  array<int|string, array<string, mixed>>  $rawOutcomes
     * @return array<int, array{action: string, replacement_inventory_item_id: ?int, note: ?string}>
     */
    public function normalizeAssetOutcomes(Ticket $ticket, TicketStatus $newEnum, array $rawOutcomes): array
    {
        if (! in_array($newEnum, [TicketStatus::Finished, TicketStatus::Failed], true) || empty($rawOutcomes)) {
            return [];
        }

        $linkedItems = $ticket->linkedInventoryItems();
        $linkedIds = $linkedItems->pluck('id')->all();
        $byAssetCode = $linkedItems->keyBy(static fn (InventoryItem $item): string => strtoupper((string) $item->asset_code));

        $normalizedOutcomes = [];
        $claimedReplacements = [];

        foreach ($rawOutcomes as $rawKey => $outcome) {
            if (! is_array($outcome)) {
                continue;
            }

            $itemId = is_numeric($rawKey)
                ? (int) $rawKey
                : ($byAssetCode->get(strtoupper(trim((string) ($outcome['asset_code'] ?? $rawKey))))?->id ?? 0);

            if ($itemId <= 0 && ! empty($outcome['inventory_item_id'])) {
                $itemId = (int) $outcome['inventory_item_id'];
            }

            if ($itemId <= 0 || ! in_array($itemId, $linkedIds, true)) {
                continue;
            }

            $action = (string) ($outcome['action'] ?? '');
            if (TicketAssetResolution::tryFrom($action) === null) {
                throw ValidationException::withMessages([
                    "asset_outcomes.{$rawKey}.action" => 'Aksi resolusi aset tidak valid.',
                ]);
            }

            $replacementId = ! empty($outcome['replacement_inventory_item_id'])
                ? (int) $outcome['replacement_inventory_item_id']
                : null;

            if ($replacementId === null && ! empty($outcome['replacement_asset_code'])) {
                $codeMatch = InventoryItem::whereRaw('UPPER(asset_code) = ?', [strtoupper(trim((string) $outcome['replacement_asset_code']))])->first();
                $replacementId = $codeMatch?->id;
            }

            if ($action === TicketAssetResolution::Replaced->value) {
                if ($replacementId === null) {
                    throw ValidationException::withMessages([
                        "asset_outcomes.{$rawKey}.replacement_inventory_item_id" => 'Aset pengganti wajib dipilih ketika status aset adalah Diganti Aset Lain.',
                    ]);
                }

                if ($replacementId === $itemId) {
                    throw ValidationException::withMessages([
                        "asset_outcomes.{$rawKey}.replacement_inventory_item_id" => 'Aset pengganti tidak boleh sama dengan aset yang rusak.',
                    ]);
                }

                if (in_array($replacementId, $claimedReplacements, true)) {
                    throw ValidationException::withMessages([
                        "asset_outcomes.{$rawKey}.replacement_inventory_item_id" => 'Satu aset pengganti hanya dapat menggantikan satu aset rusak dalam tiket yang sama.',
                    ]);
                }

                $replacement = InventoryItem::find($replacementId);
                if (! $replacement
                    || $replacement->status === InventoryStatus::Retired->value
                    || in_array($replacement->condition, [InventoryCondition::Retired->value, InventoryCondition::Damaged->value], true)
                ) {
                    throw ValidationException::withMessages([
                        "asset_outcomes.{$rawKey}.replacement_inventory_item_id" => 'Aset pengganti harus berada dalam kondisi baik dan bukan aset rusak atau afkir.',
                    ]);
                }

                $claimedReplacements[] = $replacementId;
            }

            $normalizedOutcomes[$itemId] = [
                'action' => $action,
                'replacement_inventory_item_id' => $replacementId,
                'note' => isset($outcome['note']) && trim((string) $outcome['note']) !== ''
                    ? trim((string) $outcome['note'])
                    : null,
            ];
        }

        return $normalizedOutcomes;
    }

    /**
     * Transition ticket status cleanly with SLA, inventory synchronization, audit log, and system message.
     *
     * @param  array{
     *     status_note?: ?string,
     *     central_ticket_ref?: ?string,
     *     cancel_reason?: ?string,
     *     transferred_unit?: ?string,
     *     asset_outcomes?: array<int|string, array<string, mixed>>
     * }  $payload
     */
    public function transitionStatus(
        Ticket $ticket,
        TicketStatus $newEnum,
        User $actor,
        array $payload = [],
        bool $allowDirectCompletionFromOpen = false,
        ?string $channelSuffix = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): Ticket {
        $currentEnum = $ticket->statusEnum() ?? TicketStatus::Open;

        $normalizedOutcomes = $this->normalizeAssetOutcomes(
            $ticket,
            $newEnum,
            $payload['asset_outcomes'] ?? []
        );

        // When a field technician finishes/fails an Open ticket directly from WhatsApp Hotline,
        // step through InProgress cleanly inside the same transaction so state & SLA invariants hold.
        $needsIntermediateInProgress = $allowDirectCompletionFromOpen
            && $currentEnum === TicketStatus::Open
            && in_array($newEnum, [TicketStatus::Finished, TicketStatus::Failed], true);

        if (! $needsIntermediateInProgress && ($currentEnum === $newEnum || ! $currentEnum->canTransitionTo($newEnum))) {
            throw ValidationException::withMessages([
                'status' => "Perubahan status dari {$currentEnum->label()} ke {$newEnum->label()} tidak diizinkan.",
            ]);
        }

        return DB::transaction(function () use (
            $ticket,
            $currentEnum,
            $newEnum,
            $actor,
            $payload,
            $normalizedOutcomes,
            $needsIntermediateInProgress,
            $channelSuffix,
            $ipAddress,
            $userAgent
        ): Ticket {
            if ($needsIntermediateInProgress) {
                $this->applySingleTransition(
                    ticket: $ticket,
                    currentEnum: $currentEnum,
                    newEnum: TicketStatus::InProgress,
                    actor: $actor,
                    payload: [],
                    normalizedOutcomes: [],
                    channelSuffix: $channelSuffix,
                    recordSystemMessage: false,
                );
                $ticket->refresh();
                $currentEnum = TicketStatus::InProgress;
            }

            $this->applySingleTransition(
                ticket: $ticket,
                currentEnum: $currentEnum,
                newEnum: $newEnum,
                actor: $actor,
                payload: $payload,
                normalizedOutcomes: $normalizedOutcomes,
                channelSuffix: $channelSuffix,
                recordSystemMessage: true,
            );

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'ticket.status_updated',
                'model_type' => Ticket::class,
                'model_id' => $ticket->id,
                'new_values' => [
                    'ticket_number' => $ticket->ticket_number,
                    'status' => $newEnum->value,
                    'channel' => $channelSuffix ?: 'web',
                ],
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'created_at' => now(),
            ]);

            return $ticket->fresh(['user', 'assignee', 'collaborators', 'inventoryItem', 'inventoryItems', 'messages.user']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, array{action: string, replacement_inventory_item_id: ?int, note: ?string}>  $normalizedOutcomes
     */
    private function applySingleTransition(
        Ticket $ticket,
        TicketStatus $currentEnum,
        TicketStatus $newEnum,
        User $actor,
        array $payload,
        array $normalizedOutcomes,
        ?string $channelSuffix,
        bool $recordSystemMessage
    ): void {
        $now = now();
        $updateData = [
            'status' => $newEnum->value,
        ];

        if (! empty($payload['central_ticket_ref'])) {
            $updateData['central_ticket_ref'] = $payload['central_ticket_ref'];
        }

        if (! empty($payload['status_note'])) {
            $updateData['status_note'] = $payload['status_note'];
        }

        if ($newEnum === TicketStatus::Canceled) {
            $updateData['cancel_reason'] = $payload['cancel_reason'];
            $updateData['transferred_unit'] = ($payload['cancel_reason'] ?? null) === 'transferred_unit'
                ? ($payload['transferred_unit'] ?? null)
                : null;
        }

        if ($newEnum === TicketStatus::Redirected) {
            $updateData['scope'] = 'escalated_central';
            $updateData['authority'] = 'central';
        } elseif ($currentEnum === TicketStatus::Redirected && $newEnum === TicketStatus::InProgress) {
            $updateData['scope'] = 'internal_surabaya';
            $updateData['authority'] = 'local';
        } elseif ($ticket->scope === 'needs_clarification' && $newEnum === TicketStatus::InProgress) {
            $updateData['scope'] = 'internal_surabaya';
        }

        if ($newEnum->stopsSla()) {
            $updateData['resolved_at'] = $now;
        } elseif ($currentEnum === TicketStatus::Failed && $newEnum === TicketStatus::InProgress) {
            $updateData['resolved_at'] = null;
        }

        if ($newEnum === TicketStatus::InProgress && ! $ticket->assigned_to) {
            $updateData['assigned_to'] = $actor->id;
        }

        if ($newEnum->pausesSla() && ! $ticket->sla_paused_at) {
            $updateData['sla_paused_at'] = $now;

            TicketSlaLog::create([
                'ticket_id' => $ticket->id,
                'paused_at' => $now,
                'reason' => 'Koordinasi Sistem Terpusat',
                'created_by' => $actor->id,
            ]);
        } elseif (! $newEnum->pausesSla() && $ticket->sla_paused_at) {
            $duration = (int) $ticket->sla_paused_at->diffInMinutes($now);
            if ($ticket->sla_due_at && ! $newEnum->stopsSla()) {
                $updateData['sla_due_at'] = $ticket->sla_due_at->copy()->addMinutes($duration);
            } elseif (! $ticket->sla_due_at && $newEnum === TicketStatus::InProgress) {
                $updateData['sla_due_at'] = $now->copy()->addHours(24);
            }

            $activeLog = $ticket->slaLogs()->whereNull('resumed_at')->latest()->first();
            if ($activeLog) {
                $activeLog->update([
                    'resumed_at' => $now,
                    'duration_minutes' => $duration,
                ]);
            }

            $updateData['sla_paused_at'] = null;
        }

        $ticket->update($updateData);
        $assetSummaries = $this->inventorySync->syncFromTicket(
            $ticket,
            $actor,
            $payload['status_note'] ?? null,
            $normalizedOutcomes
        );

        if (! $recordSystemMessage) {
            return;
        }

        $detailNote = '';
        if ($newEnum === TicketStatus::Canceled) {
            if ($ticket->cancel_reason === 'transferred_unit' && $ticket->transferred_unit) {
                $detailNote = " (Dialihkan ke unit kampus: **{$ticket->transferred_unit}**)";
            } else {
                $detailNote = ' (Dibatalkan / diselesaikan mandiri oleh pelapor)';
            }
        }
        if (! empty($payload['status_note'])) {
            $detailNote .= "\n\n*Catatan:* {$payload['status_note']}";
        }
        if (! empty($assetSummaries) && in_array($newEnum, [TicketStatus::Finished, TicketStatus::Failed], true)) {
            $detailNote .= "\n\n**Ringkasan Aset:**\n• ".implode("\n• ", $assetSummaries);
        }

        $viaTag = $channelSuffix ? " ({$channelSuffix})" : '';

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => $actor->id,
            'sender_type' => 'system',
            'message' => "**Status Diperbarui{$viaTag}:** Status tiket diubah menjadi **{$ticket->user_status_label}** oleh **{$actor->name}**{$detailNote}.",
        ]);
    }
}
