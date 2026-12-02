<?php

use App\Models\AuditLog;
use App\Models\CampusLocation;
use App\Models\InventoryCategory;
use App\Models\InventoryConditionLookup;
use App\Models\InventoryStatusLookup;
use App\Models\InventoryType;
use App\Models\ServiceCatalog;
use App\Models\Unit;
use App\Models\User;
use App\Services\PublicServiceHealthService;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    PublicServiceHealthService::forgetCache();
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);

    $this->admin = User::factory()->create(['is_active' => true]);
    $this->admin->assignRole('super-admin');

    $this->staff = User::factory()->create(['is_active' => true]);
    $this->staff->assignRole('staff');
});

test('admin can download CSV templates for all 7 master data resources', function (string $resource, string $expectedHeader) {
    $response = $this->actingAs($this->admin)
        ->get(route('admin.master-data.template', $resource))
        ->assertOk();

    expect((string) $response->headers->get('content-type'))->toContain('text/csv')
        ->and($response->streamedContent())->toContain($expectedHeader);
})->with([
    ['units', 'name,code'],
    ['locations', 'type,name,code,parent_code'],
    ['services', 'category,name,sla_resolution_hours,authority,icon,description,is_active,sort_order'],
    ['inventory-categories', 'name,code,description,is_active'],
    ['inventory-types', 'name,code,description,is_active'],
    ['inventory-statuses', 'name,code,color,is_active'],
    ['inventory-conditions', 'name,code,color,is_active'],
]);

test('admin can CSV upsert units and bulk delete selected units', function () {
    Unit::create(['name' => 'PuTI Lama', 'code' => 'PUTI']);

    $csv = implode("\n", [
        'name,code',
        'Direktorat PuTI Baru,puti',
        'Bagian Keuangan,KEU',
        ',KODE_KOSONG',
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.master-data.import-csv', 'units'), [
            'file' => UploadedFile::fake()->createWithContent('units.csv', $csv),
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'units']))
        ->assertSessionHas('success', 'Import CSV selesai: 1 baru, 1 diperbarui, 1 dilewati.');

    expect(Unit::count())->toBe(2)
        ->and(Unit::whereRaw('LOWER(code) = ?', ['puti'])->value('name'))->toBe('Direktorat PuTI Baru')
        ->and(AuditLog::where('action', 'master_data.units.imported')->exists())->toBeTrue();

    $keu = Unit::where('code', 'KEU')->firstOrFail();

    // Activate is not allowed on units
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.bulk-action', 'units'), [
            'action' => 'activate',
            'ids' => [$keu->id],
        ])
        ->assertSessionHasErrors('action');

    // Bulk delete works cleanly
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.bulk-action', 'units'), [
            'action' => 'delete',
            'ids' => [$keu->id],
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'units']));

    expect(Unit::whereKey($keu->id)->exists())->toBeFalse()
        ->and(AuditLog::where('action', 'master_data.units.bulk_delete')->exists())->toBeTrue();
});

test('admin can CSV import campus locations out of order and resolve parent hierarchy automatically', function () {
    // Deliberately list room -> floor -> building in reverse order
    $csv = implode("\n", [
        'type,name,code,parent_code',
        'room,Lab 201,LAB-201,GD-A-L2',
        'floor,Lantai 2,GD-A-L2,GD-A',
        'building,Gedung A,GD-A,',
        'invalid,Salah Tipe,ERR-1,',
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.master-data.import-csv', 'locations'), [
            'file' => UploadedFile::fake()->createWithContent('locations.csv', $csv),
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'locations']))
        ->assertSessionHas('success', 'Import CSV selesai: 3 baru, 0 diperbarui, 1 dilewati.');

    $building = CampusLocation::where('code', 'GD-A')->firstOrFail();
    $floor = CampusLocation::where('code', 'GD-A-L2')->firstOrFail();
    $room = CampusLocation::where('code', 'LAB-201')->firstOrFail();

    expect($floor->parent_id)->toBe($building->id)
        ->and($room->parent_id)->toBe($floor->id);

    $this->actingAs($this->admin)
        ->post(route('admin.master-data.bulk-action', 'locations'), [
            'action' => 'delete',
            'ids' => [$room->id],
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'locations']));

    expect(CampusLocation::whereKey($room->id)->exists())->toBeFalse();
});

test('admin can CSV upsert and bulk toggle or delete inventory lookup tables', function () {
    // 1. Inventory Categories
    $catCsv = "name,code,description,is_active\nPerangkat Jaringan,NET,Switch & AP,1\nAudio Visual,AV,Proyektor,1";
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.import-csv', 'inventory-categories'), [
            'file' => UploadedFile::fake()->createWithContent('cats.csv', $catCsv),
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'inventory-categories']));

    $cat = InventoryCategory::where('code', 'NET')->firstOrFail();
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.bulk-action', 'inventory-categories'), [
            'action' => 'deactivate',
            'ids' => [$cat->id],
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'inventory-categories']));
    expect($cat->fresh()->is_active)->toBeFalse();

    // 2. Inventory Types
    $typeCsv = "name,code,description,is_active\nAset Fisik Baru,physical_v2,Perangkat keras,1";
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.import-csv', 'inventory-types'), [
            'file' => UploadedFile::fake()->createWithContent('types.csv', $typeCsv),
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'inventory-types']));

    $type = InventoryType::where('code', 'physical_v2')->firstOrFail();
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.bulk-action', 'inventory-types'), [
            'action' => 'delete',
            'ids' => [$type->id],
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'inventory-types']));
    expect(InventoryType::whereKey($type->id)->exists())->toBeFalse();

    // 3. Inventory Statuses
    $statusCsv = "name,code,color,is_active\nCadangan Lab,lab_spare,blue,1";
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.import-csv', 'inventory-statuses'), [
            'file' => UploadedFile::fake()->createWithContent('statuses.csv', $statusCsv),
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'inventory-statuses']));

    $status = InventoryStatusLookup::where('code', 'lab_spare')->firstOrFail();
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.bulk-action', 'inventory-statuses'), [
            'action' => 'deactivate',
            'ids' => [$status->id],
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'inventory-statuses']));
    expect($status->fresh()->is_active)->toBeFalse();

    // 4. Inventory Conditions
    $condCsv = "name,code,color,is_active\nPerlu Kalibrasi,calibrate,amber,1";
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.import-csv', 'inventory-conditions'), [
            'file' => UploadedFile::fake()->createWithContent('conditions.csv', $condCsv),
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'inventory-conditions']));

    $cond = InventoryConditionLookup::where('code', 'calibrate')->firstOrFail();
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.bulk-action', 'inventory-conditions'), [
            'action' => 'activate',
            'ids' => [$cond->id],
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'inventory-conditions']));
    expect($cond->fresh()->is_active)->toBeTrue();
});

test('services bulk delete via unified endpoint flushes public landing cache and non-admin receives 403', function () {
    $svc = ServiceCatalog::create([
        'category' => 'Lainnya',
        'name' => 'Layanan Sementara Hapus',
        'sla_resolution_hours' => 12,
        'is_active' => true,
    ]);

    // Non-admin blocked
    $this->actingAs($this->staff)
        ->post(route('admin.master-data.bulk-action', 'services'), [
            'action' => 'delete',
            'ids' => [$svc->id],
        ])
        ->assertStatus(403);

    // Warm landing cache
    $this->get('/')->assertOk()->assertSee('Layanan Sementara Hapus');

    // Admin bulk deletes
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.bulk-action', 'services'), [
            'action' => 'delete',
            'ids' => [$svc->id],
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'services']));

    expect(ServiceCatalog::whereKey($svc->id)->exists())->toBeFalse();
    $this->get('/')->assertOk()->assertDontSee('Layanan Sementara Hapus');
});

test('master data bulk delete blocks in-use units and core inventory type codes', function () {
    $usedUnit = Unit::create(['name' => 'Unit Terpakai', 'code' => 'USED']);
    $freeUnit = Unit::create(['name' => 'Unit Kosong', 'code' => 'FREE']);
    User::factory()->create(['unit_id' => $usedUnit->id]);

    $this->actingAs($this->admin)
        ->post(route('admin.master-data.bulk-action', 'units'), [
            'action' => 'delete',
            'ids' => [$usedUnit->id, $freeUnit->id],
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'units']));

    expect(Unit::whereKey($usedUnit->id)->exists())->toBeTrue()
        ->and(Unit::whereKey($freeUnit->id)->exists())->toBeFalse();

    $coreType = InventoryType::firstOrCreate(['code' => 'physical'], ['name' => 'Aset Fisik', 'is_active' => true]);
    $this->actingAs($this->admin)
        ->post(route('admin.master-data.bulk-action', 'inventory-types'), [
            'action' => 'delete',
            'ids' => [$coreType->id],
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'inventory-types']))
        ->assertSessionHas('error');

    expect(InventoryType::whereKey($coreType->id)->exists())->toBeTrue();
});
