<?php

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\MaintenanceStatus;
use App\Enums\TicketAssetResolution;
use App\Enums\TicketStatus;
use App\Models\CampusLocation;
use App\Models\InventoryHistory;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenance;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Tests\TestCase;

/** @var TestCase $this */
test('asset broken and fixed in the same ticket saves previous status and restores condition and operational status', function (): void {
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $location = CampusLocation::create(['name' => 'Lab Jaringan A', 'type' => 'room', 'code' => 'LAB-A']);

    $item = InventoryItem::factory()->create([
        'condition' => InventoryCondition::Good->value,
        'status' => InventoryStatus::InUse->value,
        'campus_location_id' => $location->id,
        'location_detail' => 'Rak 1',
    ]);

    $ticket = Ticket::factory()->open()->create(['assigned_to' => $staff->id]);
    $ticket->syncInventoryItems([$item->id]);

    // Move to in_progress -> asset condition & status both switch to maintenance, previous_status saved
    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::InProgress->value,
            'status_note' => 'Sedang pengecekan modul power.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->condition)->toBe(InventoryCondition::Maintenance->value);
    expect($item->status)->toBe(InventoryStatus::Maintenance->value);
    expect($ticket->inventoryItems()->first()?->pivot?->previous_status)->toBe(InventoryStatus::InUse->value);

    // Finish ticket as repaired -> condition good, status restored to in_use
    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Finished->value,
            'status_note' => 'Power supply diganti dan unit normal kembali.',
            'asset_outcomes' => [
                $item->id => [
                    'action' => TicketAssetResolution::Repaired->value,
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->condition)->toBe(InventoryCondition::Good->value);
    expect($item->status)->toBe(InventoryStatus::InUse->value);
    expect($item->last_maintained_at)->not->toBeNull();
    expect($ticket->inventoryItems()->first()?->pivot?->resolution_action)->toBe(TicketAssetResolution::Repaired->value);
    expect(InventoryMaintenance::where('ticket_id', $ticket->id)
        ->where('inventory_item_id', $item->id)
        ->where('status', MaintenanceStatus::Completed->value)
        ->exists())->toBeTrue();
});

test('asset broken and replaced by another inventory item retires old item and deploys replacement to same location', function (): void {
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $building = CampusLocation::create(['name' => 'Gedung B', 'type' => 'building', 'code' => 'GD-B']);
    $room = CampusLocation::create(['name' => 'Ruang 204', 'type' => 'room', 'code' => 'R204', 'parent_id' => $building->id]);

    $brokenAsset = InventoryItem::factory()->create([
        'asset_code' => 'INV-PUTI-2026-8101',
        'name' => 'Switch Akses Lantai 2',
        'condition' => InventoryCondition::Good->value,
        'status' => InventoryStatus::InUse->value,
        'building_id' => $building->id,
        'campus_location_id' => $room->id,
        'location_detail' => 'Rack Panel B2',
    ]);

    $spareAsset = InventoryItem::factory()->create([
        'asset_code' => 'INV-PUTI-2026-8102',
        'name' => 'Switch Cadangan PuTI',
        'condition' => InventoryCondition::Good->value,
        'status' => InventoryStatus::Spare->value,
        'location_detail' => 'Gudang PuTI',
    ]);

    $ticket = Ticket::factory()->inProgress()->create(['assigned_to' => $staff->id]);
    $ticket->syncInventoryItems([$brokenAsset->id]);

    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Finished->value,
            'status_note' => 'Switch lama port terbakar dan diganti unit cadangan.',
            'asset_outcomes' => [
                $brokenAsset->id => [
                    'action' => TicketAssetResolution::Replaced->value,
                    'replacement_inventory_item_id' => $spareAsset->id,
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $brokenAsset->refresh();
    $spareAsset->refresh();

    expect($brokenAsset->condition)->toBe(InventoryCondition::Damaged->value);
    expect($brokenAsset->status)->toBe(InventoryStatus::Retired->value);

    expect($spareAsset->condition)->toBe(InventoryCondition::Good->value);
    expect($spareAsset->status)->toBe(InventoryStatus::InUse->value);
    expect($spareAsset->building_id)->toBe($building->id);
    expect($spareAsset->campus_location_id)->toBe($room->id);
    expect($spareAsset->location_detail)->toBe('Rack Panel B2');

    expect(InventoryHistory::where('inventory_item_id', $spareAsset->id)
        ->where('change_type', 'mutation')
        ->where('new_status', InventoryStatus::InUse->value)
        ->exists())->toBeTrue();

    $pivot = $ticket->inventoryItems()->first()?->pivot;
    expect($pivot?->resolution_action)->toBe(TicketAssetResolution::Replaced->value);
    expect($pivot?->replacement_inventory_item_id)->toBe($spareAsset->id);

    $this->actingAs($staff)
        ->get(route('ticket.show', $ticket))
        ->assertOk()
        ->assertSee('Diganti oleh:')
        ->assertSee($spareAsset->asset_code);
});

test('asset broken and flagged as needs_procurement updates inventory status and renders across inventory and ticket views', function (): void {
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);

    $item = InventoryItem::factory()->create([
        'asset_code' => 'INV-PUTI-2026-8201',
        'name' => 'Proyektor Ruang 101',
        'condition' => InventoryCondition::Good->value,
        'status' => InventoryStatus::InUse->value,
    ]);

    $ticket = Ticket::factory()->inProgress()->create(['assigned_to' => $staff->id]);
    $ticket->syncInventoryItems([$item->id]);

    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Failed->value,
            'status_note' => 'Mainboard dan lampu proyektor mati total, perlu beli unit baru.',
            'asset_outcomes' => [
                $item->id => [
                    'action' => TicketAssetResolution::NeedsProcurement->value,
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->condition)->toBe(InventoryCondition::Damaged->value);
    expect($item->status)->toBe(InventoryStatus::NeedsProcurement->value);
    expect($item->status_label)->toBe('Perlu Pengadaan / Beli Baru');

    expect(InventoryHistory::where('inventory_item_id', $item->id)
        ->where('change_type', 'ticket_sync')
        ->where('new_status', InventoryStatus::NeedsProcurement->value)
        ->exists())->toBeTrue();

    $this->actingAs($staff)
        ->get(route('ticket.show', $ticket))
        ->assertOk()
        ->assertSee('Perlu Pengadaan / Beli Baru');

    $this->actingAs($staff)
        ->get(route('inventory.show', $item))
        ->assertOk()
        ->assertSee('Perlu Pengadaan / Beli Baru');
});

test('multi-asset ticket supports mixed outcomes in a single submission atomically', function (): void {
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);

    $itemRepaired = InventoryItem::factory()->create(['status' => InventoryStatus::InUse->value]);
    $itemReplaced = InventoryItem::factory()->create(['status' => InventoryStatus::InUse->value, 'location_detail' => 'Lab C']);
    $itemProcurement = InventoryItem::factory()->create(['status' => InventoryStatus::InUse->value]);
    $spare = InventoryItem::factory()->create(['status' => InventoryStatus::Spare->value, 'condition' => InventoryCondition::Good->value]);

    $ticket = Ticket::factory()->inProgress()->create(['assigned_to' => $staff->id]);
    $ticket->syncInventoryItems([$itemRepaired->id, $itemReplaced->id, $itemProcurement->id]);

    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Finished->value,
            'status_note' => 'Penanganan selesai untuk seluruh aset lab.',
            'asset_outcomes' => [
                $itemRepaired->id => ['action' => TicketAssetResolution::Repaired->value],
                $itemReplaced->id => [
                    'action' => TicketAssetResolution::Replaced->value,
                    'replacement_inventory_item_id' => $spare->id,
                ],
                $itemProcurement->id => ['action' => TicketAssetResolution::NeedsProcurement->value],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($itemRepaired->fresh()->condition)->toBe(InventoryCondition::Good->value);
    expect($itemRepaired->fresh()->status)->toBe(InventoryStatus::InUse->value);

    expect($itemReplaced->fresh()->condition)->toBe(InventoryCondition::Damaged->value);
    expect($itemReplaced->fresh()->status)->toBe(InventoryStatus::Retired->value);

    expect($spare->fresh()->status)->toBe(InventoryStatus::InUse->value);
    expect($spare->fresh()->location_detail)->toBe('Lab C');

    expect($itemProcurement->fresh()->condition)->toBe(InventoryCondition::Damaged->value);
    expect($itemProcurement->fresh()->status)->toBe(InventoryStatus::NeedsProcurement->value);

    expect(TicketMessage::where('ticket_id', $ticket->id)
        ->where('sender_type', 'system')
        ->where('message', 'like', '%Ringkasan Aset%')
        ->exists())->toBeTrue();
});

test('replacement validation rejects missing, self, retired, damaged, or duplicate replacement assets', function (): void {
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);

    $asset1 = InventoryItem::factory()->create(['status' => InventoryStatus::InUse->value]);
    $asset2 = InventoryItem::factory()->create(['status' => InventoryStatus::InUse->value]);
    $retiredSpare = InventoryItem::factory()->create(['status' => InventoryStatus::Retired->value, 'condition' => InventoryCondition::Retired->value]);
    $damagedSpare = InventoryItem::factory()->create(['status' => InventoryStatus::Spare->value, 'condition' => InventoryCondition::Damaged->value]);
    $goodSpare = InventoryItem::factory()->create(['status' => InventoryStatus::Spare->value, 'condition' => InventoryCondition::Good->value]);

    $ticket = Ticket::factory()->inProgress()->create(['assigned_to' => $staff->id]);
    $ticket->syncInventoryItems([$asset1->id, $asset2->id]);

    // Missing replacement ID
    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Finished->value,
            'asset_outcomes' => [
                $asset1->id => ['action' => TicketAssetResolution::Replaced->value],
            ],
        ])
        ->assertSessionHasErrors("asset_outcomes.{$asset1->id}.replacement_inventory_item_id");

    // Self-replacement
    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Finished->value,
            'asset_outcomes' => [
                $asset1->id => [
                    'action' => TicketAssetResolution::Replaced->value,
                    'replacement_inventory_item_id' => $asset1->id,
                ],
            ],
        ])
        ->assertSessionHasErrors("asset_outcomes.{$asset1->id}.replacement_inventory_item_id");

    // Retired replacement
    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Finished->value,
            'asset_outcomes' => [
                $asset1->id => [
                    'action' => TicketAssetResolution::Replaced->value,
                    'replacement_inventory_item_id' => $retiredSpare->id,
                ],
            ],
        ])
        ->assertSessionHasErrors("asset_outcomes.{$asset1->id}.replacement_inventory_item_id");

    // Damaged replacement
    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Finished->value,
            'asset_outcomes' => [
                $asset1->id => [
                    'action' => TicketAssetResolution::Replaced->value,
                    'replacement_inventory_item_id' => $damagedSpare->id,
                ],
            ],
        ])
        ->assertSessionHasErrors("asset_outcomes.{$asset1->id}.replacement_inventory_item_id");

    // Duplicate replacement assigned to two assets in same ticket
    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Finished->value,
            'asset_outcomes' => [
                $asset1->id => [
                    'action' => TicketAssetResolution::Replaced->value,
                    'replacement_inventory_item_id' => $goodSpare->id,
                ],
                $asset2->id => [
                    'action' => TicketAssetResolution::Replaced->value,
                    'replacement_inventory_item_id' => $goodSpare->id,
                ],
            ],
        ])
        ->assertSessionHasErrors("asset_outcomes.{$asset2->id}.replacement_inventory_item_id");

    // Atomic: ticket status must remain in_progress after failed validations
    expect($ticket->fresh()->status)->toBe(TicketStatus::InProgress->value);
});

test('canceling an in-progress ticket restores both good condition and prior operational status', function (): void {
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);

    $item = InventoryItem::factory()->create([
        'condition' => InventoryCondition::Good->value,
        'status' => InventoryStatus::InUse->value,
    ]);

    $ticket = Ticket::factory()->open()->create(['assigned_to' => $staff->id]);
    $ticket->syncInventoryItems([$item->id]);

    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::InProgress->value,
        ])
        ->assertSessionHasNoErrors();

    expect($item->fresh()->condition)->toBe(InventoryCondition::Maintenance->value);
    expect($item->fresh()->status)->toBe(InventoryStatus::Maintenance->value);

    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Canceled->value,
            'cancel_reason' => 'user_withdrawn',
            'status_note' => 'Laporan dibatalkan pelapor.',
        ])
        ->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->condition)->toBe(InventoryCondition::Good->value);
    expect($item->status)->toBe(InventoryStatus::InUse->value);
});

test('staff can mark one asset damaged or needs_procurement mid-ticket without closing ticket and closing preserves that decision', function (): void {
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);

    $assetFixed = InventoryItem::factory()->create([
        'asset_code' => 'INV-PUTI-2026-8301',
        'condition' => InventoryCondition::Good->value,
        'status' => InventoryStatus::InUse->value,
    ]);
    $assetBroken = InventoryItem::factory()->create([
        'asset_code' => 'INV-PUTI-2026-8302',
        'condition' => InventoryCondition::Good->value,
        'status' => InventoryStatus::InUse->value,
    ]);

    $ticket = Ticket::factory()->open()->create(['assigned_to' => $staff->id]);
    $ticket->syncInventoryItems([$assetFixed->id, $assetBroken->id]);

    // Start ticket -> both assets enter maintenance
    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), ['status' => TicketStatus::InProgress->value])
        ->assertSessionHasNoErrors();

    // Mid-ticket: mark assetBroken as needs_procurement while ticket stays in_progress
    $this->actingAs($staff)
        ->patch(route('ticket.update-asset-outcome', [$ticket, $assetBroken]), [
            'action' => TicketAssetResolution::NeedsProcurement->value,
            'note' => 'Motherboard hangus, harus beli unit baru.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($ticket->fresh()->status)->toBe(TicketStatus::InProgress->value);
    expect($assetBroken->fresh()->condition)->toBe(InventoryCondition::Damaged->value);
    expect($assetBroken->fresh()->status)->toBe(InventoryStatus::NeedsProcurement->value);
    expect($assetFixed->fresh()->condition)->toBe(InventoryCondition::Maintenance->value);

    // Later: finish ticket without overriding asset_outcomes -> assetFixed becomes good/in_use, assetBroken STAYS needs_procurement!
    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Finished->value,
            'status_note' => 'PC pertama selesai, PC kedua sudah dicatat untuk pengadaan.',
        ])
        ->assertSessionHasNoErrors();

    expect($assetFixed->fresh()->condition)->toBe(InventoryCondition::Good->value);
    expect($assetFixed->fresh()->status)->toBe(InventoryStatus::InUse->value);

    expect($assetBroken->fresh()->condition)->toBe(InventoryCondition::Damaged->value);
    expect($assetBroken->fresh()->status)->toBe(InventoryStatus::NeedsProcurement->value);
});

test('non-staff cannot update asset outcome mid-ticket and unlinked asset returns 404', function (): void {
    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);

    $linkedAsset = InventoryItem::factory()->create();
    $unlinkedAsset = InventoryItem::factory()->create();

    $ticket = Ticket::factory()->inProgress()->create(['user_id' => $reporter->id, 'assigned_to' => $staff->id]);
    $ticket->syncInventoryItems([$linkedAsset->id]);

    $this->actingAs($reporter)
        ->patch(route('ticket.update-asset-outcome', [$ticket, $linkedAsset]), ['action' => 'damaged'])
        ->assertForbidden();

    $this->actingAs($staff)
        ->patch(route('ticket.update-asset-outcome', [$ticket, $unlinkedAsset]), ['action' => 'damaged'])
        ->assertNotFound();
});

test('staff can mark one asset damaged or needs_procurement mid-ticket without closing ticket and closing preserves that decision', function (): void {
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);

    $assetFixed = InventoryItem::factory()->create([
        'asset_code' => 'INV-PUTI-2026-8301',
        'condition' => InventoryCondition::Good->value,
        'status' => InventoryStatus::InUse->value,
    ]);
    $assetBroken = InventoryItem::factory()->create([
        'asset_code' => 'INV-PUTI-2026-8302',
        'condition' => InventoryCondition::Good->value,
        'status' => InventoryStatus::InUse->value,
    ]);

    $ticket = Ticket::factory()->open()->create(['assigned_to' => $staff->id]);
    $ticket->syncInventoryItems([$assetFixed->id, $assetBroken->id]);

    // Start ticket -> both assets enter maintenance
    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), ['status' => TicketStatus::InProgress->value])
        ->assertSessionHasNoErrors();

    // Mid-ticket: mark assetBroken as needs_procurement while ticket stays in_progress
    $this->actingAs($staff)
        ->patch(route('ticket.update-asset-outcome', [$ticket, $assetBroken]), [
            'action' => TicketAssetResolution::NeedsProcurement->value,
            'note' => 'Motherboard hangus, harus beli unit baru.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($ticket->fresh()->status)->toBe(TicketStatus::InProgress->value);
    expect($assetBroken->fresh()->condition)->toBe(InventoryCondition::Damaged->value);
    expect($assetBroken->fresh()->status)->toBe(InventoryStatus::NeedsProcurement->value);
    expect($assetFixed->fresh()->condition)->toBe(InventoryCondition::Maintenance->value);

    // Later: finish ticket without overriding asset_outcomes -> assetFixed becomes good/in_use, assetBroken STAYS needs_procurement!
    $this->actingAs($staff)
        ->patch(route('ticket.update-status', $ticket), [
            'status' => TicketStatus::Finished->value,
            'status_note' => 'PC pertama selesai, PC kedua sudah dicatat untuk pengadaan.',
        ])
        ->assertSessionHasNoErrors();

    expect($assetFixed->fresh()->condition)->toBe(InventoryCondition::Good->value);
    expect($assetFixed->fresh()->status)->toBe(InventoryStatus::InUse->value);

    expect($assetBroken->fresh()->condition)->toBe(InventoryCondition::Damaged->value);
    expect($assetBroken->fresh()->status)->toBe(InventoryStatus::NeedsProcurement->value);
});

test('non-staff cannot update asset outcome mid-ticket and unlinked asset returns 404', function (): void {
    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);

    $linkedAsset = InventoryItem::factory()->create();
    $unlinkedAsset = InventoryItem::factory()->create();

    $ticket = Ticket::factory()->inProgress()->create(['user_id' => $reporter->id, 'assigned_to' => $staff->id]);
    $ticket->syncInventoryItems([$linkedAsset->id]);

    $this->actingAs($reporter)
        ->patch(route('ticket.update-asset-outcome', [$ticket, $linkedAsset]), ['action' => 'damaged'])
        ->assertForbidden();

    $this->actingAs($staff)
        ->patch(route('ticket.update-asset-outcome', [$ticket, $unlinkedAsset]), ['action' => 'damaged'])
        ->assertNotFound();
});

