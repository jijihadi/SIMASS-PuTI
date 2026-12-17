<?php

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\MaintenanceStatus;
use App\Enums\NotificationCategory;
use App\Enums\ProcurementStatus;
use App\Models\BulkMaintenanceBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenance;
use App\Models\InventoryProcurement;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ProcurementRfqService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'unit-head', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);

    foreach (['view-inventory', 'create-inventory', 'manage-inventory', 'manage-maintenance'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
});

test('staff can create a procurement, edit dynamic RAB formulas, and unit head approves it', function () {
    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('staff');
    $staff->givePermissionTo(['view-inventory', 'manage-inventory']);

    $unitHead = User::factory()->create(['is_active' => true]);
    $unitHead->assignRole('unit-head');
    $unitHead->givePermissionTo('view-inventory');

    $this->actingAs($staff)
        ->post(route('inventory.procurements.store'), [
            'title' => 'Pengadaan 5 Workstation Lab Desain',
            'type' => 'new_procurement',
            'pic_user_id' => $staff->id,
            'budget_ceiling' => 75000000,
            'item_name' => 'PC Workstation Pro',
            'category' => 'Komputer & PC Lab',
            'asset_type' => 'physical',
            'brand_model' => 'Dell OptiPlex 7090',
            'quantity' => 5,
            'unit_estimate' => 12000000,
        ])
        ->assertRedirect();

    $procurement = InventoryProcurement::firstOrFail();
    expect($procurement->procurement_code)->toStartWith('PGD-PUTI-')
        ->and($procurement->items()->count())->toBe(1)
        ->and($procurement->documents()->where('doc_type', 'rab')->exists())->toBeTrue()
        ->and($procurement->documents()->where('doc_type', 'tech_spec')->exists())->toBeTrue();

    $this->actingAs($staff)->get(route('inventory.procurements.index'))->assertOk();
    $this->actingAs($staff)->get(route('inventory.procurements.show', $procurement))->assertOk();

    // Staff submits spec for review
    $this->actingAs($staff)
        ->patch(route('inventory.procurements.submit-spec', $procurement))
        ->assertRedirect();
    expect($procurement->fresh()->status)->toBe(ProcurementStatus::SpecReview->value);

    // Staff without unit-head role cannot approve
    $this->actingAs($staff)
        ->patch(route('inventory.procurements.approve', $procurement))
        ->assertForbidden();

    // Unit Head approves and freezes initial RAB snapshot + notifies PIC
    $this->actingAs($unitHead)
        ->patch(route('inventory.procurements.approve', $procurement), [
            'budget_ceiling' => 72000000,
        ])
        ->assertRedirect();

    $procurement->refresh();
    expect($procurement->status)->toBe(ProcurementStatus::Approved->value)
        ->and($procurement->approved_by)->toBe($unitHead->id)
        ->and($procurement->rabSnapshots()->count())->toBe(1)
        ->and($staff->notifications()->where('data->category', NotificationCategory::Procurement->value)->exists())->toBeTrue();
});

test('ticket and bulk batch escalations create linked procurements and lock replaced source items', function () {
    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('staff');
    $staff->givePermissionTo(['view-inventory', 'manage-inventory', 'manage-maintenance']);

    $unitHead = User::factory()->create(['is_active' => true]);
    $unitHead->assignRole('unit-head');

    $damagedItem = InventoryItem::factory()->create([
        'condition' => InventoryCondition::Damaged->value,
        'status' => InventoryStatus::NeedsProcurement->value,
    ]);

    $ticket = Ticket::factory()->create([
        'user_id' => $staff->id,
        'assigned_to' => $staff->id,
        'inventory_item_id' => $damagedItem->id,
    ]);
    $ticket->inventoryItems()->syncWithoutDetaching([
        $damagedItem->id => ['resolution_action' => 'needs_procurement'],
    ]);

    $this->actingAs($staff)
        ->post(route('inventory.procurements.escalate-ticket', $ticket))
        ->assertRedirect();

    $proc = InventoryProcurement::where('source_ticket_id', $ticket->id)->firstOrFail();
    expect($proc->items()->first()?->source_item_id)->toBe($damagedItem->id);

    // Attempting to claim the same locked source_item_id in another active procurement fails validation
    $this->actingAs($staff)
        ->post(route('inventory.procurements.store'), [
            'title' => 'Pengadaan Duplikat',
            'type' => 'replacement_full_change',
            'source_item_id' => $damagedItem->id,
            'item_name' => 'Replacement Attempt',
            'category' => $damagedItem->category,
            'asset_type' => 'physical',
            'quantity' => 1,
        ])
        ->assertSessionHasErrors('source_item_id');

    // Bulk batch failed asset escalation works cleanly on another damaged asset
    $batchAsset = InventoryItem::factory()->create([
        'condition' => InventoryCondition::Damaged->value,
    ]);
    $batch = BulkMaintenanceBatch::create([
        'batch_code' => BulkMaintenanceBatch::generateBatchCode(),
        'title' => 'Audit Lab 201',
        'maintenance_type' => 'inspection',
        'status' => MaintenanceStatus::Completed->value,
        'performed_by' => $staff->id,
    ]);
    InventoryMaintenance::create([
        'maintenance_code' => InventoryMaintenance::generateMaintenanceCode(),
        'inventory_item_id' => $batchAsset->id,
        'bulk_batch_id' => $batch->id,
        'type' => 'inspection',
        'status' => MaintenanceStatus::Failed->value,
        'result_condition' => InventoryCondition::Damaged->value,
        'performed_by' => $staff->id,
        'title' => 'Switch Mati Total',
    ]);

    $this->actingAs($staff)
        ->post(route('inventory.procurements.escalate-batch', $batch))
        ->assertRedirect();

    $batch->refresh();
    expect($batch->escalated_to_procurement_id)->not->toBeNull()
        ->and(InventoryProcurement::find($batch->escalated_to_procurement_id))->not->toBeNull();
});

test('staff can create multi-item procurement at once and addItem syncs into draft RAB and tech spec', function () {
    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('staff');
    $staff->givePermissionTo(['view-inventory', 'manage-inventory']);

    $viewer = User::factory()->create(['is_active' => true]);
    $viewer->assignRole('unit-head');
    $viewer->givePermissionTo('view-inventory');

    $this->actingAs($viewer)
        ->get(route('inventory.procurements.create'))
        ->assertForbidden();

    $this->actingAs($staff)
        ->get(route('inventory.procurements.create'))
        ->assertOk()
        ->assertSee('Buat Proyek Pengadaan Baru');

    $this->actingAs($staff)
        ->post(route('inventory.procurements.store'), [
            'title' => 'Pengadaan Paket Infrastruktur Lab 302',
            'type' => 'new_procurement',
            'items' => [
                [
                    'item_name' => 'Workstation Lab 302',
                    'category' => 'Komputer & PC Lab',
                    'asset_type' => 'physical',
                    'brand_model' => 'Dell OptiPlex 7090',
                    'quantity' => 2,
                    'unit_estimate' => 10000000,
                ],
                [
                    'item_name' => 'Switch Access 24P',
                    'category' => 'Perangkat Jaringan',
                    'asset_type' => 'physical',
                    'brand_model' => 'Mikrotik CSS326',
                    'quantity' => 1,
                    'unit_estimate' => 2500000,
                ],
            ],
        ])
        ->assertRedirect();

    $proc = InventoryProcurement::where('title', 'Pengadaan Paket Infrastruktur Lab 302')->firstOrFail();
    $rabDoc = $proc->documents()->where('doc_type', 'rab')->firstOrFail();
    $techDoc = $proc->documents()->where('doc_type', 'tech_spec')->firstOrFail();

    expect($proc->items()->count())->toBe(2)
        ->and($rabDoc->rows_json)->toHaveCount(2)
        ->and((float) $rabDoc->computed_totals_json['dpp_internal'])->toBe(22500000.0)
        ->and($techDoc->rows_json)->toHaveCount(2);

    // Appending a 3rd item via addItem syncs into both draft RAB and Tech Spec
    $this->actingAs($staff)
        ->post(route('inventory.procurements.items.store', $proc), [
            'item_name' => 'Lisensi Antivirus Kampus',
            'category' => 'Digital & Lisensi Software',
            'asset_type' => 'digital',
            'quantity' => 5,
            'unit_estimate' => 500000,
        ])
        ->assertRedirect();

    $rabDoc->refresh();
    $techDoc->refresh();

    expect($proc->items()->count())->toBe(3)
        ->and($rabDoc->rows_json)->toHaveCount(3)
        ->and((float) $rabDoc->computed_totals_json['dpp_internal'])->toBe(25000000.0)
        ->and($techDoc->rows_json)->toHaveCount(3);
});

test('procurement item reference link and image flow safely to vendor RFQ portal and CSV export', function () {
    Storage::fake('public');

    $staff = User::factory()->create(['is_active' => true]);
    $staff->givePermissionTo(['view-inventory', 'manage-inventory']);

    // Reject javascript: XSS reference URL
    $this->actingAs($staff)
        ->post(route('inventory.procurements.store'), [
            'title' => 'Pengadaan Uji XSS URL',
            'type' => 'new_procurement',
            'items' => [
                [
                    'item_name' => 'Switch 24 Port',
                    'category' => 'Jaringan & Switch',
                    'asset_type' => 'physical',
                    'quantity' => 1,
                    'reference_url' => 'javascript:alert(1)',
                ],
            ],
        ])
        ->assertSessionHasErrors('items.0.reference_url');

    $fakeImage = UploadedFile::fake()->image('switch-ref.png', 300, 300);

    $this->actingAs($staff)
        ->post(route('inventory.procurements.store'), [
            'title' => 'Pengadaan Switch & AP Dengan Referensi',
            'type' => 'new_procurement',
            'items' => [
                [
                    'item_name' => 'Switch Core 24 Port PoE',
                    'category' => 'Jaringan & Switch',
                    'asset_type' => 'physical',
                    'brand_model' => 'MikroTik CRS328',
                    'reference_url' => 'https://e-katalog.lkpp.go.id/katalog/produk/detail/12345',
                    'reference_image' => $fakeImage,
                    'quantity' => 2,
                    'unit_estimate' => 5500000,
                ],
            ],
        ])
        ->assertRedirect();

    $proc = InventoryProcurement::with('items')->latest('id')->first();
    expect($proc)->not->toBeNull();

    $item = $proc->items->first();
    expect($item->reference_url)->toBe('https://e-katalog.lkpp.go.id/katalog/produk/detail/12345')
        ->and($item->reference_image_path)->not->toBeNull();
    Storage::disk('public')->assertExists($item->reference_image_path);

    // Issue vendor RFQ invite and verify public vendor view + CSV expose reference link & image
    $rfqService = app(ProcurementRfqService::class);
    $issued = $rfqService->createVendorInvite($proc, [
        'vendor_name' => 'PT Vendor Jaringan Nusantara',
        'vendor_email' => 'sales@vendor.example',
    ], now()->addDays(7), $staff->id);

    $plainToken = $issued['plain_token'];

    $this->get(route('rfq.show', ['token' => $plainToken]))
        ->assertOk()
        ->assertSee('Unduh RAB Publik (Excel .xlsx)')
        ->assertSee('https://e-katalog.lkpp.go.id/katalog/produk/detail/12345')
        ->assertSee('Lihat Referensi')
        ->assertSee('Perbesar Foto')
        ->assertSee($item->reference_image_path);

    $xlsxResponse = $this->get(route('rfq.xlsx', ['token' => $plainToken]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $xlsxBinary = $xlsxResponse->getContent();
    $tmpZip = tempnam(sys_get_temp_dir(), 'test_xlsx_');
    file_put_contents($tmpZip, $xlsxBinary);
    $zip = new ZipArchive;
    expect($zip->open($tmpZip))->toBeTrue();
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $stylesXml = $zip->getFromName('xl/styles.xml');
    $zip->close();
    @unlink($tmpZip);

    expect($sheetXml)->toContain('Switch Core 24 Port PoE')
        ->and($sheetXml)->toContain('https://e-katalog.lkpp.go.id/katalog/produk/detail/12345')
        ->and($sheetXml)->toContain('<f>D8*F8</f>')
        ->and($sheetXml)->toContain('<f>SUM(G8:G8)</f>')
        ->and($sheetXml)->not->toContain('5500000')
        ->and($stylesXml)->toContain('Rp ');

    $csvResponse = $this->get(route('rfq.csv', ['token' => $plainToken]))->assertOk();
    $csvContent = $csvResponse->streamedContent();
    expect($csvContent)->toContain('Referensi URL')
        ->and($csvContent)->toContain('https://e-katalog.lkpp.go.id/katalog/produk/detail/12345');

    // Update reference URL and remove image
    $oldPath = $item->reference_image_path;
    $this->actingAs($staff)
        ->patch(route('inventory.procurements.items.reference', [$proc, $item]), [
            'reference_url' => 'https://mikrotik.com/product/crs328_24p_4s_rm',
            'remove_reference_image' => '1',
        ])
        ->assertRedirect();

    $item->refresh();
    expect($item->reference_url)->toBe('https://mikrotik.com/product/crs328_24p_4s_rm')
        ->and($item->reference_image_path)->toBeNull();
    Storage::disk('public')->assertMissing($oldPath);

    // Verify procurement detail shows Cetak PDF + Excel (.xlsx) and archived document XLSX export works
    $rabDoc = $proc->documents()->where('doc_type', 'rab')->latest('id')->first();
    expect($rabDoc)->not->toBeNull();

    $this->actingAs($staff)
        ->get(route('inventory.procurements.show', $proc))
        ->assertOk()
        ->assertSee('Cetak PDF')
        ->assertSee('Excel (.xlsx)');

    $docXlsx = $this->actingAs($staff)
        ->get(route('inventory.procurements.documents.xlsx', [$proc, $rabDoc]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $tmpDocZip = tempnam(sys_get_temp_dir(), 'test_doc_xlsx_');
    file_put_contents($tmpDocZip, $docXlsx->getContent());
    $docZip = new ZipArchive;
    expect($docZip->open($tmpDocZip))->toBeTrue();
    $docSheetXml = $docZip->getFromName('xl/worksheets/sheet1.xml');
    $docZip->close();
    @unlink($tmpDocZip);

    expect($docSheetXml)->toContain('Switch Core 24 Port PoE');

    $this->actingAs($staff)
        ->get(route('inventory.procurements.rab.xlsx', $proc))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    // Anti-IDOR: cannot update item reference or download document under a different procurement
    $otherProc = InventoryProcurement::create([
        'procurement_code' => InventoryProcurement::generateProcurementCode(),
        'title' => 'Pengadaan Lain',
        'type' => 'new_procurement',
        'status' => ProcurementStatus::Draft->value,
        'created_by' => $staff->id,
    ]);

    $this->actingAs($staff)
        ->patch(route('inventory.procurements.items.reference', [$otherProc, $item]), [
            'reference_url' => 'https://example.com/hijack',
        ])
        ->assertNotFound();

    $this->actingAs($staff)
        ->get(route('inventory.procurements.documents.xlsx', [$otherProc, $rabDoc]))
        ->assertNotFound();
});

test('procurement index returns compact partial fragment without layout shell', function () {
    $staff = User::factory()->create(['is_active' => true]);
    $staff->givePermissionTo('view-inventory');

    InventoryProcurement::create([
        'procurement_code' => 'PRC-PARTIAL-001',
        'title' => 'Pengadaan Uji Fragment',
        'type' => 'new_procurement',
        'status' => ProcurementStatus::Draft->value,
        'created_by' => $staff->id,
    ]);

    $this->actingAs($staff)
        ->get(route('inventory.procurements.index'))
        ->assertOk()
        ->assertSee('Cari Pengadaan')
        ->assertDontSee('Cari Aset');

    $this->actingAs($staff)
        ->get(route('inventory.procurements.index', ['partial' => 1]))
        ->assertOk()
        ->assertSee('data-procurement-table-card', false)
        ->assertSee('PRC-PARTIAL-001')
        ->assertDontSee('<!DOCTYPE html>', false);
});
