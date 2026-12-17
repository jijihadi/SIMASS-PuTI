<?php

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\ProcurementStatus;
use App\Models\CampusLocation;
use App\Models\InventoryHistory;
use App\Models\InventoryItem;
use App\Models\InventoryProcurement;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'unit-head', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);

    foreach (['view-inventory', 'manage-inventory'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
});

test('partial delivery commissions INV-PUTI items, creates BAST versions, guards over-receiving, and retires replaced source asset', function () {
    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('staff');
    $staff->givePermissionTo(['view-inventory', 'manage-inventory']);

    $unitHead = User::factory()->create(['is_active' => true]);
    $unitHead->assignRole('unit-head');

    $labRoom = CampusLocation::create(['name' => 'Lab Komputer 301', 'type' => 'room']);

    $oldBrokenAsset = InventoryItem::factory()->create([
        'name' => 'Switch Distribusi Lama',
        'condition' => InventoryCondition::Damaged->value,
        'status' => InventoryStatus::NeedsProcurement->value,
        'campus_location_id' => $labRoom->id,
    ]);

    $proc = InventoryProcurement::create([
        'procurement_code' => InventoryProcurement::generateProcurementCode(),
        'title' => 'Penggantian 3 Switch Distribusi',
        'type' => 'replacement_full_change',
        'status' => ProcurementStatus::Executing->value,
        'campus_location_id' => $labRoom->id,
        'pic_user_id' => $staff->id,
        'created_by' => $staff->id,
        'approved_by' => $unitHead->id,
        'approved_at' => now(),
    ]);

    $procItem = $proc->items()->create([
        'action_type' => 'full_replacement',
        'source_item_id' => $oldBrokenAsset->id,
        'category' => 'Perangkat Jaringan',
        'asset_type' => 'physical',
        'item_name' => 'Switch Cisco Catalyst',
        'brand_model' => 'C9200L-24T',
        'quantity' => 3,
        'unit_estimate' => 15000000,
        'target_location_id' => $labRoom->id,
        'status' => 'ordered',
    ]);

    // Batch 1 partial delivery: 2 of 3 units
    $this->actingAs($staff)
        ->post(route('inventory.procurements.commission', $proc), [
            'deliveries' => [
                $procItem->id => [
                    'receive_qty' => 2,
                    'serial_numbers' => "CSC-001\nCSC-002",
                ],
            ],
            'bast_notes' => 'Pengiriman Termin 1',
        ])
        ->assertRedirect();

    $proc->refresh();
    $procItem->refresh();
    expect($proc->status)->toBe(ProcurementStatus::Handover->value)
        ->and($procItem->received_quantity)->toBe(2)
        ->and($procItem->status)->toBe('partial')
        ->and($oldBrokenAsset->fresh()->status)->toBe(InventoryStatus::NeedsProcurement->value);

    // Over-receiving guard: requesting 2 when remaining is 1 must fail cleanly
    $this->actingAs($staff)
        ->post(route('inventory.procurements.commission', $proc), [
            'deliveries' => [
                $procItem->id => ['receive_qty' => 2],
            ],
        ])
        ->assertSessionHasErrors("deliveries.{$procItem->id}.receive_qty");

    // Batch 2 final delivery: remaining 1 unit
    $this->actingAs($staff)
        ->post(route('inventory.procurements.commission', $proc), [
            'deliveries' => [
                $procItem->id => [
                    'receive_qty' => 1,
                    'serial_numbers' => 'CSC-003',
                ],
            ],
            'bast_notes' => 'Pelunasan Termin 2',
        ])
        ->assertRedirect();

    $proc->refresh();
    $procItem->refresh();
    $oldBrokenAsset->refresh();

    expect($proc->status)->toBe(ProcurementStatus::Completed->value)
        ->and($procItem->received_quantity)->toBe(3)
        ->and($procItem->status)->toBe('commissioned')
        ->and($oldBrokenAsset->status)->toBe(InventoryStatus::Retired->value)
        ->and(InventoryItem::where('serial_number', 'CSC-001')->exists())->toBeTrue()
        ->and(InventoryItem::where('serial_number', 'CSC-002')->exists())->toBeTrue()
        ->and(InventoryItem::where('serial_number', 'CSC-003')->exists())->toBeTrue()
        ->and(InventoryHistory::where('inventory_procurement_id', $proc->id)->count())->toBe(4); // 3 new + 1 retired old

    // Printable HTML BAST document renders cleanly
    $bastDoc = $proc->documents()->where('doc_type', 'bast')->latest('id')->firstOrFail();
    $this->actingAs($staff)
        ->get(route('inventory.procurements.documents.print', [$proc, $bastDoc]))
        ->assertOk()
        ->assertSee('Switch Cisco Catalyst');
});
