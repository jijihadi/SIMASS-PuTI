<?php

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\MaintenanceStatus;
use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\BulkMaintenanceBatch;
use App\Models\CampusLocation;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenance;
use App\Models\Ticket;
use App\Models\User;
use App\Services\InventoryImportService;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    foreach (['view-inventory', 'create-inventory', 'manage-inventory', 'manage-maintenance'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

    $this->admin = User::factory()->create(['is_active' => true]);
    $this->admin->assignRole('super-admin');
});

test('inventory CSV import handles UTF-8 BOM and resolves floor scoped to building', function () {
    $buildingA = CampusLocation::create(['type' => 'building', 'name' => 'Gedung A', 'code' => 'GD-A']);
    $buildingB = CampusLocation::create(['type' => 'building', 'name' => 'Gedung B', 'code' => 'GD-B']);
    CampusLocation::create(['type' => 'floor', 'name' => 'Lantai 2', 'parent_id' => $buildingA->id]);
    $floorB2 = CampusLocation::create(['type' => 'floor', 'name' => 'Lantai 2', 'parent_id' => $buildingB->id]);

    $csv = "\xEF\xBB\xBFkode_aset,nama,kategori,tipe,gedung,lantai,status,kondisi\n"
        ."INV-BOM-001,Switch Core B2,Perangkat Jaringan,fisik,Gedung B,Lantai 2,active,good\n";

    $file = UploadedFile::fake()->createWithContent('inventory_bom.csv', $csv);

    $service = app(InventoryImportService::class);
    $rows = $service->parseUploadedFile($file);
    $result = $service->importRows($rows, $this->admin->id);

    expect($result['imported'])->toBe(1)
        ->and($result['errors'])->toBeEmpty();

    $item = InventoryItem::where('asset_code', 'INV-BOM-001')->firstOrFail();
    expect($item->building_id)->toBe($buildingB->id)
        ->and($item->floor_id)->toBe($floorB2->id);
});

test('guarded inventory bulk retire and delete block assets with open tickets or active maintenance', function () {
    $freeItem = InventoryItem::factory()->create(['status' => InventoryStatus::Active->value, 'condition' => InventoryCondition::Good->value]);
    $ticketedItem = InventoryItem::factory()->create(['status' => InventoryStatus::Active->value, 'condition' => InventoryCondition::Good->value]);

    Ticket::factory()->create([
        'user_id' => $this->admin->id,
        'inventory_item_id' => $ticketedItem->id,
        'status' => TicketStatus::Open->value,
    ]);

    // Bulk retire: freeItem retired, ticketedItem blocked
    $this->actingAs($this->admin)
        ->post(route('inventory.bulk-action'), [
            'action' => 'retire',
            'ids' => [$freeItem->id, $ticketedItem->id],
        ])
        ->assertRedirect(route('inventory.index'));

    expect($freeItem->fresh()->status)->toBe(InventoryStatus::Retired->value)
        ->and($ticketedItem->fresh()->status)->toBe(InventoryStatus::Active->value)
        ->and(AuditLog::where('action', 'inventory.bulk_retire')->exists())->toBeTrue();

    // Bulk delete: freeItem deleted, ticketedItem still protected
    $this->actingAs($this->admin)
        ->post(route('inventory.bulk-action'), [
            'action' => 'delete',
            'ids' => [$freeItem->id, $ticketedItem->id],
        ])
        ->assertRedirect(route('inventory.index'));

    expect(InventoryItem::whereKey($freeItem->id)->exists())->toBeFalse()
        ->and(InventoryItem::whereKey($ticketedItem->id)->exists())->toBeTrue();
});

test('bulk maintenance batch can be canceled safely and restores item condition to good', function () {
    $item = InventoryItem::factory()->create(['condition' => InventoryCondition::Good->value]);

    $this->actingAs($this->admin)
        ->post(route('inventory.bulk.store'), [
            'title' => 'Preventive Lab A',
            'maintenance_type' => 'preventive',
            'item_ids' => [$item->id],
        ])
        ->assertRedirect();

    $batch = BulkMaintenanceBatch::latest('id')->firstOrFail();
    expect($item->fresh()->condition)->toBe(InventoryCondition::Maintenance->value);

    $this->actingAs($this->admin)
        ->patch(route('inventory.bulk.cancel', $batch))
        ->assertRedirect(route('inventory.bulk.show', $batch));

    expect($batch->fresh()->status)->toBe(MaintenanceStatus::Failed->value)
        ->and($item->fresh()->condition)->toBe(InventoryCondition::Good->value)
        ->and(InventoryMaintenance::where('bulk_batch_id', $batch->id)->value('status'))->toBe(MaintenanceStatus::Failed->value)
        ->and(AuditLog::where('action', 'bulk_maintenance.canceled')->exists())->toBeTrue();
});
