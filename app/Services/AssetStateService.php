<?php

namespace App\Services;

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Models\InventoryItem;

class AssetStateService
{
    /**
     * Capture the current location, status, and condition snapshot before mutating an item.
     *
     * @return array{location: string, status: string, condition: string}
     */
    public function captureState(InventoryItem $item): array
    {
        $item->loadMissing(['building', 'floor', 'campusLocation']);

        return [
            'location' => $item->display_location,
            'status' => (string) $item->status,
            'condition' => (string) $item->condition,
        ];
    }

    /**
     * Atomically update an InventoryItem and append a consistent InventoryHistory snapshot.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function applyState(
        InventoryItem $item,
        array $attributes,
        string $changeType,
        string $notes,
        ?int $userId = null,
        ?int $procurementId = null
    ): InventoryItem {
        $oldState = $this->captureState($item);

        $item->update($attributes);
        $item->load(['building', 'floor', 'campusLocation']);

        $item->recordHistory(
            changeType: $changeType,
            oldState: $oldState,
            notes: $notes,
            userId: $userId,
            procurementId: $procurementId,
        );

        return $item;
    }

    /**
     * Register a newly commissioned inventory item and write its creation history entry.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function registerItem(
        array $attributes,
        string $notes,
        ?int $userId = null,
        ?int $procurementId = null,
        string $changeType = 'procurement'
    ): InventoryItem {
        if (empty($attributes['asset_code'])) {
            $attributes['asset_code'] = InventoryItem::generateAssetCode();
        }

        $item = InventoryItem::create($attributes);
        $item->load(['building', 'floor', 'campusLocation']);

        $item->recordHistory(
            changeType: $changeType,
            oldState: [],
            notes: $notes,
            userId: $userId,
            procurementId: $procurementId,
        );

        return $item;
    }

    /**
     * Retire a replaced source inventory item when its replacement asset is commissioned.
     */
    public function retireReplacedItem(
        InventoryItem $sourceItem,
        InventoryItem $replacementItem,
        string $procurementCode,
        ?int $userId = null,
        ?int $procurementId = null
    ): InventoryItem {
        return $this->applyState(
            item: $sourceItem,
            attributes: [
                'status' => InventoryStatus::Retired->value,
                'condition' => InventoryCondition::Damaged->value,
            ],
            changeType: 'procurement',
            notes: "Aset dinonaktifkan / afkir setelah diganti oleh {$replacementItem->asset_code} ({$replacementItem->name}) melalui Pengadaan {$procurementCode}.",
            userId: $userId,
            procurementId: $procurementId,
        );
    }
}
