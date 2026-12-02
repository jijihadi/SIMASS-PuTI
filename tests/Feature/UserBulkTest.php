<?php

use App\Models\AuditLog;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    Permission::firstOrCreate(['name' => 'access-admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'manage-users', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'manage-presence', 'guard_name' => 'web']);

    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    $staffRole = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'student-staff', 'guard_name' => 'web']);

    $this->superAdmin = User::factory()->create(['is_active' => true]);
    $this->superAdmin->assignRole('super-admin');

    $this->subAdmin = User::factory()->create(['is_active' => true]);
    $this->subAdmin->assignRole($staffRole);
    $this->subAdmin->givePermissionTo(['access-admin', 'manage-users']);

    $this->plainUser = User::factory()->create(['is_active' => true]);
});

test('admin can download users CSV template', function () {
    $response = $this->actingAs($this->superAdmin)
        ->get(route('admin.users.template'))
        ->assertOk();

    expect((string) $response->headers->get('content-type'))->toContain('text/csv')
        ->and($response->streamedContent())->toContain('name,username,email,nim,phone,type,position,unit_code,role');
});

test('hardened CSV import normalizes case, allows relay/nullable email, blocks non-super-admin escalation, and keeps PII out of AuditLog', function () {
    $unit = Unit::create(['name' => 'Direktorat PuTI', 'code' => 'PUTI']);

    $csv = implode("\n", [
        'name,username,email,nim,phone,type,position,unit_code,role',
        'Apple Relay User,RelayOne,Relay+Tag@privaterelay.appleid.com,1203210001,081234567890,Student Staff,Asisten,puti,student-staff',
        'Null Email User,NullEmailOne,,1203210002,081234567891,Staf,Teknisi,PUTI,staff',
        'Duplicate Email,DupEmailUser,relay+tag@privaterelay.appleid.com,,,Staf,Teknisi,PUTI,staff',
        'Blocked Super,BadSuper,badsuper@example.com,,,Staf,Admin,PUTI,super-admin',
    ]);

    $this->actingAs($this->subAdmin)
        ->post(route('admin.users.import-csv'), [
            'csv_file' => UploadedFile::fake()->createWithContent('users.csv', "\xEF\xBB\xBF".$csv),
        ])
        ->assertRedirect();

    $relay = User::where('username', 'relayone')->firstOrFail();
    $nullEmail = User::where('username', 'nullemailone')->firstOrFail();

    expect($relay->email)->toBe('relay+tag@privaterelay.appleid.com')
        ->and($relay->unit_id)->toBe($unit->id)
        ->and($nullEmail->email)->toBeNull()
        ->and(User::where('username', 'dupemailuser')->exists())->toBeFalse()
        ->and(User::where('username', 'badsuper')->exists())->toBeFalse();

    $audit = AuditLog::where('action', 'user.imported')->latest('id')->firstOrFail();
    $serializedAudit = json_encode($audit->new_values);
    expect($serializedAudit)->not->toContain('privaterelay.appleid.com')
        ->and($serializedAudit)->not->toContain('081234567890')
        ->and($serializedAudit)->not->toContain('1203210001');
});

test('bulk user actions enforce batch-wide super-admin protection and per-model soft delete frees username and email', function () {
    $unit = Unit::create(['name' => 'Unit Jaringan', 'code' => 'NET']);
    $u1 = User::factory()->create(['username' => 'reusable_user', 'email' => 'reusable@example.com', 'is_active' => true]);
    $u1->assignRole('staff');

    // Bulk assign unit
    $this->actingAs($this->superAdmin)
        ->post(route('admin.users.bulk-action'), [
            'action' => 'assign_unit',
            'ids' => [$u1->id],
            'unit_id' => $unit->id,
        ])
        ->assertRedirect();
    expect($u1->fresh()->unit_id)->toBe($unit->id);

    // Bulk deactivate attempting self + u1 -> self blocked, u1 deactivated
    $this->actingAs($this->superAdmin)
        ->post(route('admin.users.bulk-action'), [
            'action' => 'deactivate',
            'ids' => [$this->superAdmin->id, $u1->id],
        ])
        ->assertRedirect();
    expect($this->superAdmin->fresh()->is_active)->toBeTrue()
        ->and($u1->fresh()->is_active)->toBeFalse();

    // Bulk soft-delete iterates per model so User::softDeleted clears username/email
    $this->actingAs($this->superAdmin)
        ->post(route('admin.users.bulk-action'), [
            'action' => 'delete',
            'ids' => [$u1->id],
        ])
        ->assertRedirect();

    $trashed = User::withTrashed()->findOrFail($u1->id);
    expect($trashed->deleted_at)->not->toBeNull()
        ->and($trashed->username)->toBeNull()
        ->and($trashed->email)->toBeNull();

    // Re-creating the same username & email succeeds cleanly
    $recreated = User::factory()->create(['username' => 'reusable_user', 'email' => 'reusable@example.com']);
    expect($recreated->exists)->toBeTrue();
});

test('student-staff routes require manage-presence permission', function () {
    $this->actingAs($this->plainUser)
        ->get(route('presence.student-staff'))
        ->assertStatus(403);

    $this->actingAs($this->superAdmin)
        ->get(route('presence.student-staff'))
        ->assertOk();
});
