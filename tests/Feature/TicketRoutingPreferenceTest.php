<?php

use App\Models\AuditLog;
use App\Models\Presence;
use App\Models\ServiceCatalog;
use App\Models\Unit;
use App\Models\User;
use App\Services\TicketAssignmentService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function (): void {
    Permission::firstOrCreate(['name' => 'assign-ticket', 'guard_name' => 'web']);

    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])->givePermissionTo('assign-ticket');
    Role::firstOrCreate(['name' => 'unit-head', 'guard_name' => 'web'])->givePermissionTo('assign-ticket');
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'student-staff', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
});

test('only super-admin and unit-head (assign-ticket holders) can access and update ticketing routing preferences', function (): void {
    $superAdmin = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $superAdmin->assignRole('super-admin');

    $unitHead = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $unitHead->assignRole('unit-head');

    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $staff->assignRole('staff');

    $studentStaff = User::factory()->create(['is_active' => true, 'type' => 'Student Staff']);
    $studentStaff->assignRole('student-staff');

    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);
    $reporter->assignRole('user');

    $service = ServiceCatalog::create([
        'category' => 'Jaringan',
        'name' => 'Wi-Fi Kampus',
        'sla_resolution_hours' => 6,
        'authority' => 'local',
        'is_active' => true,
        'default_team_size' => 1,
    ]);

    foreach ([$superAdmin, $unitHead] as $authorized) {
        $this->actingAs($authorized)
            ->get(route('ticket.routing.index'))
            ->assertOk()
            ->assertSee('Preferensi Auto-Assign Tiket')
            ->assertSee('Wi-Fi Kampus');
    }

    foreach ([$staff, $studentStaff, $reporter] as $unauthorized) {
        $this->actingAs($unauthorized)
            ->get(route('ticket.routing.index'))
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->patch(route('ticket.routing.services.update', $service), [
                'default_team_size' => 2,
            ])
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->patch(route('ticket.routing.staff.update', $studentStaff), [
                'can_be_pic' => false,
            ])
            ->assertForbidden();
    }
});

test('unit-head can configure service routing preferences and auto-assign immediately honors them', function (): void {
    $unitHead = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $unitHead->assignRole('unit-head');

    $unitNet = Unit::create(['name' => 'Network Ops', 'code' => 'NET']);

    $preferredPic = User::factory()->create([
        'is_active' => true,
        'can_be_pic' => true,
        'type' => 'Student Staff',
        'unit_id' => $unitNet->id,
        'name' => 'Student PIC Prioritas',
    ]);
    $preferredPic->assignRole('student-staff');

    $nonPicHelper = User::factory()->create([
        'is_active' => true,
        'can_be_pic' => false,
        'type' => 'Student Staff',
        'unit_id' => $unitNet->id,
        'name' => 'Helper Non PIC',
    ]);
    $nonPicHelper->assignRole('student-staff');

    $service = ServiceCatalog::create([
        'category' => 'Jaringan',
        'name' => 'Akses Point Gedung B',
        'sla_resolution_hours' => 8,
        'authority' => 'local',
        'is_active' => true,
        'default_team_size' => 1,
    ]);

    // Rejects Non-PIC as preferred_pic_id
    $this->actingAs($unitHead)
        ->patch(route('ticket.routing.services.update', $service), [
            'default_unit_id' => $unitNet->id,
            'preferred_pic_id' => $nonPicHelper->id,
            'default_team_size' => 2,
        ])
        ->assertSessionHasErrors('preferred_pic_id');

    // Accepts eligible PIC + default unit + team size 2
    $this->actingAs($unitHead)
        ->patch(route('ticket.routing.services.update', $service), [
            'default_unit_id' => $unitNet->id,
            'preferred_pic_id' => $preferredPic->id,
            'default_team_size' => 2,
        ])
        ->assertRedirect(route('ticket.routing.index', ['tab' => 'services']))
        ->assertSessionHasNoErrors();

    $service->refresh();
    expect($service->default_unit_id)->toBe($unitNet->id)
        ->and($service->preferred_pic_id)->toBe($preferredPic->id)
        ->and($service->default_team_size)->toBe(2);

    expect(AuditLog::where('action', 'ticket_routing.service_updated')
        ->where('model_id', $service->id)
        ->exists())->toBeTrue();

    // Mark both present on active shift and verify assignTeam() picks preferredPic + nonPicHelper
    foreach ([$preferredPic, $nonPicHelper] as $person) {
        Presence::create([
            'user_id' => $person->id,
            'tanggal' => now()->format('Y-m-d'),
            'jam_masuk' => '08:00:00',
            'jam_pulang' => null,
            'pekerjaan' => 'Support',
            'hari' => 'Senin',
        ]);
    }

    $result = app(TicketAssignmentService::class)->assignTeam($service->category, $service->name);
    expect($result['pic']?->id)->toBe($preferredPic->id)
        ->and(collect($result['members'])->pluck('id')->all())->toBe([$nonPicHelper->id])
        ->and($result['strategy'])->toBe('preferred_pic');
});

test('disabling can_be_pic from ticketing routing preferences automatically clears preferred_pic_id on services', function (): void {
    $unitHead = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $unitHead->assignRole('unit-head');

    $tech = User::factory()->create([
        'is_active' => true,
        'can_be_pic' => true,
        'type' => 'Staf',
        'name' => 'Teknisi Prioritas',
    ]);
    $tech->assignRole('staff');

    $service = ServiceCatalog::create([
        'category' => 'Infra',
        'name' => 'Firewall Kampus',
        'sla_resolution_hours' => 4,
        'authority' => 'local',
        'is_active' => true,
        'preferred_pic_id' => $tech->id,
        'default_team_size' => 1,
    ]);

    $this->actingAs($unitHead)
        ->patch(route('ticket.routing.staff.update', $tech), [
            'can_be_pic' => false,
        ])
        ->assertRedirect(route('ticket.routing.index', ['tab' => 'staff']))
        ->assertSessionHasNoErrors();

    expect($tech->fresh()->can_be_pic)->toBeFalse()
        ->and($service->fresh()->preferred_pic_id)->toBeNull()
        ->and(AuditLog::where('action', 'ticket_routing.staff_pic_eligibility_updated')
            ->where('model_id', $tech->id)
            ->exists())->toBeTrue();
});

test('unit-head can bulk save multiple service routing changes and rejects non-PIC in batch', function (): void {
    $unitHead = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $unitHead->assignRole('unit-head');

    $unit = Unit::create(['name' => 'Infrastruktur', 'code' => 'INF']);

    $eligiblePic = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Staf']);
    $eligiblePic->assignRole('staff');

    $nonPic = User::factory()->create(['is_active' => true, 'can_be_pic' => false, 'type' => 'Student Staff']);
    $nonPic->assignRole('student-staff');

    $svcA = ServiceCatalog::create([
        'category' => 'Jaringan',
        'name' => 'Layanan A',
        'sla_resolution_hours' => 6,
        'authority' => 'local',
        'is_active' => true,
        'default_team_size' => 1,
    ]);
    $svcB = ServiceCatalog::create([
        'category' => 'Jaringan',
        'name' => 'Layanan B',
        'sla_resolution_hours' => 8,
        'authority' => 'local',
        'is_active' => true,
        'default_team_size' => 1,
    ]);

    // Batch with Non-PIC fails validation
    $this->actingAs($unitHead)
        ->patch(route('ticket.routing.services.bulk-update'), [
            'items' => [
                ['id' => $svcA->id, 'default_unit_id' => $unit->id, 'preferred_pic_id' => $nonPic->id, 'default_team_size' => 2],
            ],
        ])
        ->assertSessionHasErrors('items');

    // Valid batch updates both services atomically
    $this->actingAs($unitHead)
        ->patch(route('ticket.routing.services.bulk-update'), [
            'items' => [
                ['id' => $svcA->id, 'default_unit_id' => $unit->id, 'preferred_pic_id' => $eligiblePic->id, 'default_team_size' => 2],
                ['id' => $svcB->id, 'default_unit_id' => null, 'preferred_pic_id' => null, 'default_team_size' => 3],
            ],
        ])
        ->assertRedirect(route('ticket.routing.index', ['tab' => 'services']))
        ->assertSessionHasNoErrors();

    expect($svcA->fresh()->default_unit_id)->toBe($unit->id)
        ->and($svcA->fresh()->preferred_pic_id)->toBe($eligiblePic->id)
        ->and($svcA->fresh()->default_team_size)->toBe(2)
        ->and($svcB->fresh()->default_team_size)->toBe(3)
        ->and(AuditLog::where('action', 'ticket_routing.services_bulk_updated')->exists())->toBeTrue();
});

test('unit-head can bulk edit staff eligibility and multi-select preferred services from pegawai side', function (): void {
    $unitHead = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $unitHead->assignRole('unit-head');

    $staffA = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Staf']);
    $staffA->assignRole('staff');

    $staffB = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Student Staff']);
    $staffB->assignRole('student-staff');

    $svc1 = ServiceCatalog::create(['category' => 'Jaringan', 'name' => 'Wi-Fi', 'sla_resolution_hours' => 4, 'authority' => 'local', 'is_active' => true, 'preferred_pic_id' => $staffA->id, 'default_team_size' => 1]);
    $svc2 = ServiceCatalog::create(['category' => 'Jaringan', 'name' => 'LAN', 'sla_resolution_hours' => 6, 'authority' => 'local', 'is_active' => true, 'preferred_pic_id' => null, 'default_team_size' => 1]);
    $svc3 = ServiceCatalog::create(['category' => 'Lab', 'name' => 'PC Lab', 'sla_resolution_hours' => 8, 'authority' => 'local', 'is_active' => true, 'preferred_pic_id' => $staffB->id, 'default_team_size' => 1]);

    // Staff A takes svc2 (drops svc1); Staff B becomes Non-PIC (auto-clears svc3)
    $this->actingAs($unitHead)
        ->patch(route('ticket.routing.staff.bulk-update'), [
            'items' => [
                ['id' => $staffA->id, 'can_be_pic' => true, 'preferred_service_ids' => [$svc2->id]],
                ['id' => $staffB->id, 'can_be_pic' => false, 'preferred_service_ids' => [$svc3->id]],
            ],
        ])
        ->assertRedirect(route('ticket.routing.index', ['tab' => 'staff']))
        ->assertSessionHasNoErrors();

    expect($svc1->fresh()->preferred_pic_id)->toBeNull()
        ->and($svc2->fresh()->preferred_pic_id)->toBe($staffA->id)
        ->and($staffB->fresh()->can_be_pic)->toBeFalse()
        ->and($svc3->fresh()->preferred_pic_id)->toBeNull()
        ->and(AuditLog::where('action', 'ticket_routing.staff_bulk_updated')->exists())->toBeTrue();
});

test('admin users edit syncs multi-selected preferred services and clears them when can_be_pic is disabled', function (): void {
    $superAdmin = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $superAdmin->assignRole('super-admin');

    $tech = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Staf', 'username' => 'techsync']);
    $tech->assignRole('staff');

    $svc1 = ServiceCatalog::create(['category' => 'Jaringan', 'name' => 'DNS', 'sla_resolution_hours' => 4, 'authority' => 'local', 'is_active' => true, 'default_team_size' => 1]);
    $svc2 = ServiceCatalog::create(['category' => 'Jaringan', 'name' => 'VPN', 'sla_resolution_hours' => 4, 'authority' => 'local', 'is_active' => true, 'default_team_size' => 1]);

    // Assign both services via Admin User edit
    $this->actingAs($superAdmin)
        ->put(route('admin.users.update', $tech), [
            'name' => $tech->name,
            'username' => $tech->username,
            'email' => $tech->email,
            'type' => 'Staf',
            'role' => 'staff',
            'can_be_pic' => '1',
            'sync_preferred_services' => '1',
            'preferred_service_ids' => [$svc1->id, $svc2->id],
        ])
        ->assertSessionHasNoErrors();

    expect($svc1->fresh()->preferred_pic_id)->toBe($tech->id)
        ->and($svc2->fresh()->preferred_pic_id)->toBe($tech->id);

    // Disable can_be_pic -> clears both services automatically
    $this->actingAs($superAdmin)
        ->put(route('admin.users.update', $tech), [
            'name' => $tech->name,
            'username' => $tech->username,
            'email' => $tech->email,
            'type' => 'Staf',
            'role' => 'staff',
            'can_be_pic' => '0',
            'sync_preferred_services' => '1',
            'preferred_service_ids' => [$svc1->id],
        ])
        ->assertSessionHasNoErrors();

    expect($tech->fresh()->can_be_pic)->toBeFalse()
        ->and($svc1->fresh()->preferred_pic_id)->toBeNull()
        ->and($svc2->fresh()->preferred_pic_id)->toBeNull();
});
