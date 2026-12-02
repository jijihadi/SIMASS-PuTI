<?php

use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    Permission::firstOrCreate(['name' => 'manage-holiday', 'guard_name' => 'web']);
    $superRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    $superRole->givePermissionTo('manage-holiday');

    $this->admin = User::factory()->create(['is_active' => true]);
    $this->admin->assignRole('super-admin');

    $this->regularUser = User::factory()->create(['is_active' => true]);
});

test('authorized user can download holiday CSV template and unauthorized receives 403', function () {
    $this->actingAs($this->regularUser)
        ->get(route('holiday.template'))
        ->assertStatus(403);

    $response = $this->actingAs($this->admin)
        ->get(route('holiday.template'))
        ->assertOk();

    expect((string) $response->headers->get('content-type'))->toContain('text/csv')
        ->and($response->streamedContent())->toContain('date,name,is_national');
});

test('authorized user can CSV upsert holidays and bulk delete selected holidays with audit logs', function () {
    Holiday::create(['date' => '2026-08-17', 'name' => 'Kemerdekaan Lama', 'is_national' => true]);

    $csv = implode("\n", [
        'date,name,is_national',
        '2026-08-17,Hari Kemerdekaan RI,1',
        '2026-12-26,Cuti Bersama Kampus,0',
        '2026-02-30,Tanggal Tidak Valid,1',
    ]);

    $this->actingAs($this->admin)
        ->post(route('holiday.import-csv'), [
            'file' => UploadedFile::fake()->createWithContent('holidays.csv', "\xEF\xBB\xBF".$csv),
        ])
        ->assertRedirect()
        ->assertSessionHas('status', 'Import CSV hari libur selesai: 1 baru, 1 diperbarui, 1 dilewati.');

    expect(Holiday::count())->toBe(2)
        ->and(Holiday::whereDate('date', '2026-08-17')->value('name'))->toBe('Hari Kemerdekaan RI')
        ->and(AuditLog::where('action', 'holiday.imported')->exists())->toBeTrue();

    $cuti = Holiday::whereDate('date', '2026-12-26')->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('holiday.bulk-delete'), ['ids' => [$cuti->id]])
        ->assertRedirect();

    expect(Holiday::whereKey($cuti->id)->exists())->toBeFalse()
        ->and(AuditLog::where('action', 'holiday.bulk_delete')->exists())->toBeTrue();
});
