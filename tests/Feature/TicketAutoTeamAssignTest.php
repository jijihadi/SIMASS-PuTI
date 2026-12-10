<?php

use App\Enums\RealtimeChannel;
use App\Enums\TicketStatus;
use App\Events\TicketCreated;
use App\Events\TicketMessagePosted;
use App\Events\TicketStatusUpdated;
use App\Models\Presence;
use App\Models\ServiceCatalog;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\Unit;
use App\Models\User;
use App\Services\TicketAssignmentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function (): void {
    Permission::firstOrCreate(['name' => 'assign-ticket', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'access-admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'manage-users', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'manage-master-data', 'guard_name' => 'web']);

    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])->givePermissionTo('assign-ticket');
    Role::firstOrCreate(['name' => 'unit-head', 'guard_name' => 'web'])->givePermissionTo('assign-ticket');
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'student-staff', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
});

function markPresentToday(User $user, ?string $jamPulang = null): Presence
{
    return Presence::create([
        'user_id' => $user->id,
        'tanggal' => now()->format('Y-m-d'),
        'jam_masuk' => '08:00:00',
        'jam_pulang' => $jamPulang,
        'pekerjaan' => 'Support Operasional',
        'hari' => 'Senin',
    ]);
}

test('permanent staff is auto-assigned without presence record while student-staff requires today presence', function (): void {
    $absentStudent = User::factory()->create([
        'is_active' => true,
        'can_be_pic' => true,
        'type' => 'Student Staff',
        'name' => 'Student Belum Absen',
    ]);
    $absentStudent->assignRole('student-staff');

    // No presence records at all: only absent student-staff exists -> unassigned
    $none = app(TicketAssignmentService::class)->assignTeam();
    expect($none['pic'])->toBeNull()
        ->and($none['strategy'])->toBe('unassigned');

    // Permanent staff without any presence record -> immediately eligible and picked!
    $permanentStaff = User::factory()->create([
        'is_active' => true,
        'can_be_pic' => true,
        'type' => 'Staf',
        'name' => 'Staf Tetap Tanpa Absen',
    ]);
    $permanentStaff->assignRole('staff');

    $service = ServiceCatalog::create([
        'category' => 'Jaringan & Internet',
        'name' => 'Wi-Fi Kampus Test',
        'sla_resolution_hours' => 6,
        'authority' => 'local',
        'is_active' => true,
        'preferred_pic_id' => $permanentStaff->id,
        'default_team_size' => 1,
    ]);

    $result = app(TicketAssignmentService::class)->assignTeam($service->category, $service->name);
    expect($result['pic']?->id)->toBe($permanentStaff->id)
        ->and($result['strategy'])->toBe('preferred_pic');
});

test('student-staff on active shift is eligible as PIC during auto-assign', function (): void {
    $studentStaff = User::factory()->create([
        'is_active' => true,
        'can_be_pic' => true,
        'type' => 'Student Staff',
        'name' => 'Asisten Student PIC',
    ]);
    $studentStaff->assignRole('student-staff');
    markPresentToday($studentStaff);

    $service = ServiceCatalog::create([
        'category' => 'Layanan Lab',
        'name' => 'Perbaikan PC Praktikum',
        'sla_resolution_hours' => 8,
        'authority' => 'local',
        'is_active' => true,
        'default_team_size' => 1,
    ]);

    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);

    $this->actingAs($reporter)->post(route('ticket.store'), [
        'category' => $service->category,
        'service_item' => $service->name,
        'title' => 'Komputer Lab 3 Tidak Mau Menyala',
        'description' => 'PC nomor 12 di laboratorium 3 tidak menampilkan gambar saat dinyalakan.',
        'location' => 'Lab 3',
        'priority' => 'medium',
    ])->assertRedirect();

    $ticket = Ticket::where('title', 'Komputer Lab 3 Tidak Mau Menyala')->first();
    expect($ticket)->not->toBeNull()
        ->and($ticket->assigned_to)->toBe($studentStaff->id)
        ->and($ticket->collaborators()->count())->toBe(0);
});

test('user with can_be_pic false cannot become PIC via auto, manual, or bulk assign, but can be collaborator', function (): void {
    $unit = Unit::create(['name' => 'Jaringan & Infrastruktur', 'code' => 'NET']);

    $superAdmin = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $superAdmin->assignRole('super-admin');

    $picEligible = User::factory()->create([
        'is_active' => true,
        'can_be_pic' => true,
        'type' => 'Staf',
        'unit_id' => $unit->id,
        'name' => 'Teknisi PIC Utama',
    ]);
    $picEligible->assignRole('staff');

    $nonPicStaff = User::factory()->create([
        'is_active' => true,
        'can_be_pic' => false,
        'type' => 'Student Staff',
        'unit_id' => $unit->id,
        'name' => 'Magang Non-PIC',
    ]);
    $nonPicStaff->assignRole('student-staff');

    markPresentToday($picEligible);
    markPresentToday($nonPicStaff);

    // Give picEligible higher existing workload so nonPicStaff would win on workload if eligible for PIC
    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);
    Ticket::factory()->open()->count(2)->create([
        'user_id' => $reporter->id,
        'assigned_to' => $picEligible->id,
    ]);

    $service = ServiceCatalog::create([
        'category' => 'Jaringan Kampus',
        'name' => 'Penarikan Kabel LAN',
        'sla_resolution_hours' => 12,
        'authority' => 'local',
        'is_active' => true,
        'default_unit_id' => $unit->id,
        'preferred_pic_id' => $nonPicStaff->id, // Even if misconfigured directly in DB, must not be picked as PIC
        'default_team_size' => 2,
    ]);

    $assignment = app(TicketAssignmentService::class)->assignTeam($service->category, $service->name);

    expect($assignment['pic']?->id)->toBe($picEligible->id)
        ->and(collect($assignment['members'])->pluck('id')->all())->toBe([$nonPicStaff->id]);

    // Manual assign rejects nonPicStaff as PIC
    $ticket = Ticket::factory()->open()->create(['user_id' => $reporter->id, 'assigned_to' => null]);

    $this->actingAs($superAdmin)
        ->patch(route('ticket.assign', $ticket), ['assigned_to' => $nonPicStaff->id])
        ->assertSessionHasErrors('assigned_to');

    // Bulk assign rejects nonPicStaff as PIC
    $this->actingAs($superAdmin)
        ->post(route('ticket.bulk-assign'), [
            'ticket_ids' => [$ticket->id],
            'assigned_to' => $nonPicStaff->id,
        ])
        ->assertSessionHasErrors('assigned_to');

    // Manual assign allows picEligible as PIC and nonPicStaff as collaborator
    $this->actingAs($superAdmin)
        ->patch(route('ticket.assign', $ticket), [
            'assigned_to' => $picEligible->id,
            'sync_team' => true,
            'team_member_ids' => [$nonPicStaff->id],
        ])
        ->assertSessionHasNoErrors();

    $ticket->refresh();
    expect($ticket->assigned_to)->toBe($picEligible->id)
        ->and($ticket->collaborators()->pluck('users.id')->all())->toBe([$nonPicStaff->id]);
});

test('service routing respects preferred_pic_id tier 0, default_unit_id tier 1, on-shift priority, and tier 2 global fallback', function (): void {
    $unitNet = Unit::create(['name' => 'Network Operations', 'code' => 'NETOPS']);
    $unitApp = Unit::create(['name' => 'Aplikasi Sistem', 'code' => 'APPS']);

    $preferred = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Student Staff', 'unit_id' => $unitNet->id]);
    $preferred->assignRole('student-staff');

    $unitTeammate = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Student Staff', 'unit_id' => $unitNet->id]);
    $unitTeammate->assignRole('student-staff');

    $otherUnitTech = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Staf', 'unit_id' => $unitApp->id]);
    $otherUnitTech->assignRole('staff');

    // Tier 0: preferred on-shift wins even with higher workload than unitTeammate
    markPresentToday($preferred, null);
    markPresentToday($unitTeammate, null);
    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);
    Ticket::factory()->open()->count(2)->create(['user_id' => $reporter->id, 'assigned_to' => $preferred->id]);

    $service = ServiceCatalog::create([
        'category' => 'Jaringan',
        'name' => 'Konfigurasi Switch Inti',
        'sla_resolution_hours' => 6,
        'authority' => 'local',
        'is_active' => true,
        'default_unit_id' => $unitNet->id,
        'preferred_pic_id' => $preferred->id,
        'default_team_size' => 1,
    ]);

    $tier0 = app(TicketAssignmentService::class)->assignTeam($service->category, $service->name);
    expect($tier0['pic']?->id)->toBe($preferred->id)
        ->and($tier0['strategy'])->toBe('preferred_pic');

    // Preferred already clocked out -> falls back to Tier 1 on-shift unit teammate
    Presence::where('user_id', $preferred->id)->update(['jam_pulang' => '17:00:00']);

    $tier1 = app(TicketAssignmentService::class)->assignTeam($service->category, $service->name);
    expect($tier1['pic']?->id)->toBe($unitTeammate->id)
        ->and($tier1['strategy'])->toBe('unit_match');

    // Both NETOPS members absent -> Tier 2 global fallback picks APPS technician
    Presence::whereIn('user_id', [$preferred->id, $unitTeammate->id])->delete();
    markPresentToday($otherUnitTech, null);

    $tier2 = app(TicketAssignmentService::class)->assignTeam($service->category, $service->name);
    expect($tier2['pic']?->id)->toBe($otherUnitTech->id)
        ->and($tier2['strategy'])->toBe('global_fallback');
});

test('auto-team balancing counts combined active PIC and collaborator workload and respects default team size', function (): void {
    $unit = Unit::create(['name' => 'Infrastruktur', 'code' => 'INFRA']);

    $techA = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Staf', 'unit_id' => $unit->id]);
    $techA->assignRole('staff');
    $techB = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Staf', 'unit_id' => $unit->id]);
    $techB->assignRole('staff');
    $techC = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Staf', 'unit_id' => $unit->id]);
    $techC->assignRole('staff');

    markPresentToday($techA);
    markPresentToday($techB);
    markPresentToday($techC);

    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);

    // techA has 1 active ticket as collaborator; techB and techC have 0 active tickets
    $existing = Ticket::factory()->inProgress()->create(['user_id' => $reporter->id, 'assigned_to' => $techC->id]);
    $existing->syncCollaborators([$techA->id]);

    // Give techC one more ticket so techC has 2, techA has 1 (collab), techB has 0
    Ticket::factory()->open()->create(['user_id' => $reporter->id, 'assigned_to' => $techC->id]);

    $service = ServiceCatalog::create([
        'category' => 'Data Center',
        'name' => 'Deploy Server Baru',
        'sla_resolution_hours' => 24,
        'authority' => 'local',
        'is_active' => true,
        'default_unit_id' => $unit->id,
        'default_team_size' => 2,
    ]);

    $result = app(TicketAssignmentService::class)->assignTeam($service->category, $service->name);

    // Lightest is techB (0), second lightest is techA (1 via collab) while techC has 2
    expect($result['pic']?->id)->toBe($techB->id)
        ->and(collect($result['members'])->pluck('id')->all())->toBe([$techA->id]);
});

test('strict assignment authorization: super-admin, unit-head, and current PIC (including student-staff) allowed; non-PIC staff/student-staff/collaborator/reporter get 403', function (): void {
    $superAdmin = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $superAdmin->assignRole('super-admin');

    $unitHead = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $unitHead->assignRole('unit-head');

    $picStudent = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Student Staff', 'name' => 'Student PIC']);
    $picStudent->assignRole('student-staff');

    $collaboratorStaff = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Staf', 'name' => 'Staff Kolaborator']);
    $collaboratorStaff->assignRole('staff');

    $otherStaff = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Staf', 'name' => 'Staff Lain']);
    $otherStaff->assignRole('staff');

    $otherStudent = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Student Staff']);
    $otherStudent->assignRole('student-staff');

    $helperNonPic = User::factory()->create(['is_active' => true, 'can_be_pic' => false, 'type' => 'Student Staff', 'name' => 'Anggota Baru']);
    $helperNonPic->assignRole('student-staff');

    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);

    $ticket = Ticket::factory()->open()->create([
        'user_id' => $reporter->id,
        'assigned_to' => $picStudent->id,
    ]);
    $ticket->syncCollaborators([$collaboratorStaff->id]);

    // Non-PIC actors get 403 on assign and team removal
    foreach ([$collaboratorStaff, $otherStaff, $otherStudent, $reporter] as $unauthorized) {
        $this->actingAs($unauthorized)
            ->patch(route('ticket.assign', $ticket), [
                'assigned_to' => $picStudent->id,
                'sync_team' => true,
                'team_member_ids' => [$helperNonPic->id],
            ])
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->delete(route('ticket.team.remove', [$ticket, $collaboratorStaff]))
            ->assertForbidden();
    }

    // Current student-staff PIC CAN manage team and remove collaborator
    $this->actingAs($picStudent)
        ->patch(route('ticket.assign', $ticket), [
            'assigned_to' => $picStudent->id,
            'sync_team' => true,
            'team_member_ids' => [$collaboratorStaff->id, $helperNonPic->id],
        ])
        ->assertSessionHasNoErrors();

    expect($ticket->collaborators()->pluck('users.id')->all())
        ->toEqualCanonicalizing([$collaboratorStaff->id, $helperNonPic->id]);

    $this->actingAs($picStudent)
        ->delete(route('ticket.team.remove', [$ticket, $helperNonPic]))
        ->assertSessionHasNoErrors();

    expect($ticket->collaborators()->pluck('users.id')->all())
        ->toBe([$collaboratorStaff->id]);

    // unit-head CAN reassign PIC away from student-staff
    $this->actingAs($unitHead)
        ->patch(route('ticket.assign', $ticket), ['assigned_to' => $otherStaff->id])
        ->assertSessionHasNoErrors();

    expect($ticket->fresh()->assigned_to)->toBe($otherStaff->id);

    // super-admin CAN also assign & sync team
    $this->actingAs($superAdmin)
        ->patch(route('ticket.assign', $ticket), [
            'assigned_to' => $picStudent->id,
            'sync_team' => true,
            'team_member_ids' => [],
        ])
        ->assertSessionHasNoErrors();

    expect($ticket->fresh()->assigned_to)->toBe($picStudent->id)
        ->and($ticket->collaborators()->count())->toBe(0);
});

test('my_tasks tab shows tickets where staff is PIC or collaborator and collaborator can reply as staff', function (): void {
    $staffA = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $staffA->assignRole('staff');
    $staffB = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $staffB->assignRole('staff');
    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);

    $picTicket = Ticket::factory()->open()->create([
        'user_id' => $reporter->id,
        'assigned_to' => $staffA->id,
        'title' => 'Tiket Milik PIC A',
    ]);

    $collabTicket = Ticket::factory()->inProgress()->create([
        'user_id' => $reporter->id,
        'assigned_to' => $staffB->id,
        'title' => 'Tiket Kolaborasi Staff A',
    ]);
    $collabTicket->syncCollaborators([$staffA->id]);

    $otherTicket = Ticket::factory()->open()->create([
        'user_id' => $reporter->id,
        'assigned_to' => $staffB->id,
        'title' => 'Tiket Khusus Staff B',
    ]);

    $this->actingAs($staffA)
        ->get(route('ticket.tasks', ['tab' => 'my_tasks']))
        ->assertOk()
        ->assertSee('Tugas Saya')
        ->assertSee('Tiket Milik PIC A')
        ->assertSee('Tiket Kolaborasi Staff A')
        ->assertDontSee('Tiket Khusus Staff B');

    $this->actingAs($staffA)
        ->post(route('ticket.reply', $collabTicket), [
            'message' => 'Dicek bersama oleh tim kolaborator.',
        ])
        ->assertSessionHasNoErrors();

    $reply = TicketMessage::where('ticket_id', $collabTicket->id)->latest('id')->first();
    expect($reply)->not->toBeNull()
        ->and($reply->sender_type)->toBe('staff')
        ->and($reply->user_id)->toBe($staffA->id);

    // Ensure ticket board card renders collaborator badge when team is present
    $this->actingAs($staffB)
        ->get(route('ticket.tasks', ['tab' => 'all']))
        ->assertOk()
        ->assertSee('+1 tim');
});

test('broadcast events notify both PIC and collaborators and expose team_members payload', function (): void {
    Event::fake([TicketCreated::class, TicketStatusUpdated::class, TicketMessagePosted::class]);

    $pic = User::factory()->create(['is_active' => true, 'type' => 'Staf', 'name' => 'PIC Broadcast']);
    $pic->assignRole('staff');
    $collab = User::factory()->create(['is_active' => true, 'type' => 'Student Staff', 'name' => 'Collab Broadcast']);
    $collab->assignRole('student-staff');
    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);

    $ticket = Ticket::factory()->open()->create([
        'user_id' => $reporter->id,
        'assigned_to' => $pic->id,
    ]);
    $ticket->syncCollaborators([$collab->id]);
    $ticket->unsetRelation('collaborators');

    $createdEvent = new TicketCreated($ticket);
    $createdChannels = array_map(static fn ($ch): string => $ch->name, $createdEvent->broadcastOn());
    expect($createdChannels)->toContain('private-'.RealtimeChannel::userPersonal($pic->id))
        ->toContain('private-'.RealtimeChannel::userPersonal($collab->id))
        ->and($createdEvent->broadcastWith()['team_members'])->toHaveCount(1)
        ->and($createdEvent->broadcastWith()['team_members'][0]['id'])->toBe($collab->id);

    $statusEvent = new TicketStatusUpdated($ticket);
    $statusChannels = array_map(static fn ($ch): string => $ch->name, $statusEvent->broadcastOn());
    expect($statusChannels)->toContain('private-'.RealtimeChannel::userPersonal($pic->id))
        ->toContain('private-'.RealtimeChannel::userPersonal($collab->id))
        ->toContain('private-'.RealtimeChannel::userPersonal($reporter->id))
        ->and($statusEvent->broadcastWith()['team_members'][0]['name'])->toBe('Collab Broadcast');

    $userMessage = TicketMessage::create([
        'ticket_id' => $ticket->id,
        'user_id' => $reporter->id,
        'sender_type' => 'user',
        'message' => 'Mohon update progres tim.',
    ]);
    $messageEvent = new TicketMessagePosted($userMessage);
    $messageChannels = array_map(static fn ($ch): string => $ch->name, $messageEvent->broadcastOn());
    expect($messageChannels)->toContain('private-'.RealtimeChannel::userPersonal($pic->id))
        ->toContain('private-'.RealtimeChannel::userPersonal($collab->id));
});

test('admin users can persist can_be_pic and master data services persist routing fields via UI and CSV', function (): void {
    $superAdmin = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $superAdmin->assignRole('super-admin');

    $unit = Unit::create(['name' => 'Unit Layanan IT', 'code' => 'ITOPS']);

    // Create Non-PIC staff via UserController
    $this->actingAs($superAdmin)->post(route('admin.users.store'), [
        'name' => 'Helper Baru',
        'username' => 'helperbaru',
        'email' => 'helperbaru@example.com',
        'type' => 'Student Staff',
        'unit_id' => $unit->id,
        'role' => 'student-staff',
        'can_be_pic' => '0',
    ])->assertSessionHasNoErrors();

    $nonPic = User::where('username', 'helperbaru')->firstOrFail();
    expect($nonPic->can_be_pic)->toBeFalse();

    // Create eligible PIC staff
    $this->actingAs($superAdmin)->post(route('admin.users.store'), [
        'name' => 'PIC Senior',
        'username' => 'picsenior',
        'email' => 'picsenior@example.com',
        'type' => 'Staf',
        'unit_id' => $unit->id,
        'role' => 'staff',
        'can_be_pic' => '1',
    ])->assertSessionHasNoErrors();

    $eligiblePic = User::where('username', 'picsenior')->firstOrFail();
    expect($eligiblePic->can_be_pic)->toBeTrue();

    // Master Data rejects Non-PIC user as preferred_pic_id
    $this->actingAs($superAdmin)->post(route('admin.services.store'), [
        'category' => 'Infra',
        'name' => 'Setup VLAN',
        'sla_resolution_hours' => 8,
        'authority' => 'local',
        'default_unit_id' => $unit->id,
        'preferred_pic_id' => $nonPic->id,
        'default_team_size' => 2,
    ])->assertSessionHasErrors('preferred_pic_id');

    // Master Data accepts eligible PIC and persists routing defaults
    $this->actingAs($superAdmin)->post(route('admin.services.store'), [
        'category' => 'Infra',
        'name' => 'Setup VLAN',
        'sla_resolution_hours' => 8,
        'authority' => 'local',
        'default_unit_id' => $unit->id,
        'preferred_pic_id' => $eligiblePic->id,
        'default_team_size' => 3,
    ])->assertSessionHasNoErrors();

    $service = ServiceCatalog::where('name', 'Setup VLAN')->firstOrFail();
    expect($service->default_unit_id)->toBe($unit->id)
        ->and($service->preferred_pic_id)->toBe($eligiblePic->id)
        ->and($service->default_team_size)->toBe(3);

    // CSV import supports default_unit_code, preferred_pic_username, default_team_size (ignoring non-PIC preferred username)
    $csv = implode("\n", [
        'category,name,sla_resolution_hours,authority,icon,description,is_active,sort_order,default_unit_code,preferred_pic_username,default_team_size',
        'Infra,Audit Switch,10,local,network,Audit port switch gedung,1,5,ITOPS,picsenior,2',
        'Infra,Test Non PIC Ignored,6,local,wrench,Deskripsi singkat,1,6,ITOPS,helperbaru,1',
    ]);

    $this->actingAs($superAdmin)
        ->post(route('admin.services.import-csv'), [
            'file' => UploadedFile::fake()->createWithContent('services.csv', $csv),
        ])
        ->assertSessionHasNoErrors();

    $csvValid = ServiceCatalog::where('name', 'Audit Switch')->firstOrFail();
    $csvIgnored = ServiceCatalog::where('name', 'Test Non PIC Ignored')->firstOrFail();

    expect($csvValid->default_unit_id)->toBe($unit->id)
        ->and($csvValid->preferred_pic_id)->toBe($eligiblePic->id)
        ->and($csvValid->default_team_size)->toBe(2)
        ->and($csvIgnored->default_unit_id)->toBe($unit->id)
        ->and($csvIgnored->preferred_pic_id)->toBeNull()
        ->and($csvIgnored->default_team_size)->toBe(1);
});

test('staff sees assigned ticket notify icon on landing page, portal, header, and sidebar, and tasks are ordered most urgent first', function (): void {
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf', 'name' => 'Teknisi Notif']);
    $staff->assignRole('staff');

    $otherStaff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $otherStaff->assignRole('staff');

    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);
    $reporter->assignRole('user');

    // Create low -> high -> urgent in chronological order so default latest() would NOT put urgent first
    $lowTicket = Ticket::factory()->open()->create([
        'user_id' => $reporter->id,
        'assigned_to' => $staff->id,
        'priority' => 'low',
        'title' => 'Tiket Prioritas Low',
        'created_at' => now()->subMinutes(1),
    ]);

    $highTicket = Ticket::factory()->inProgress()->create([
        'user_id' => $reporter->id,
        'assigned_to' => $otherStaff->id,
        'priority' => 'high',
        'title' => 'Tiket Prioritas High Kolab',
        'created_at' => now()->subMinutes(5),
    ]);
    $highTicket->syncCollaborators([$staff->id]);

    $urgentTicket = Ticket::factory()->open()->create([
        'user_id' => $reporter->id,
        'assigned_to' => $staff->id,
        'priority' => 'urgent',
        'title' => 'Tiket Prioritas Urgent Utama',
        'created_at' => now()->subMinutes(10),
    ]);

    // Finished ticket must NOT be counted in active assigned notify count
    Ticket::factory()->create([
        'user_id' => $reporter->id,
        'assigned_to' => $staff->id,
        'priority' => 'urgent',
        'status' => TicketStatus::Finished->value,
        'title' => 'Tiket Sudah Selesai',
    ]);

    // 1. Landing page shows notify icon with count 3 for assigned staff, hidden for guest and regular user
    $this->get(route('landing'))
        ->assertOk()
        ->assertDontSee('Tiket aktif yang perlu ditangani');

    $this->actingAs($reporter)
        ->get(route('landing'))
        ->assertOk()
        ->assertDontSee('Tiket aktif yang perlu ditangani');

    $this->actingAs($staff)
        ->get(route('landing'))
        ->assertOk()
        ->assertSee('Tiket aktif yang perlu ditangani (3)');

    // 2. Portal shows notify icon in header
    $this->actingAs($staff)
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('Tiket aktif yang perlu ditangani (3)');

    // 3. Task Board shows header badge + sidebar notify + orders tickets urgent -> high -> low
    $this->actingAs($staff)
        ->get(route('ticket.tasks', ['tab' => 'my_tasks']))
        ->assertOk()
        ->assertSee('headerAssignedBadge', false)
        ->assertSee('Tugas Ditugaskan (3)')
        ->assertSee('3 tugas Anda')
        ->assertSeeInOrder([
            'Tiket Prioritas Urgent Utama',
            'Tiket Prioritas High Kolab',
            'Tiket Prioritas Low',
        ]);
});

test('unit-head, staff, and ticket admin (assign-ticket holder) receive unassigned ticket notifications while plain student-staff does not', function (): void {
    $unitHead = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $unitHead->assignRole('unit-head');

    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $staff->assignRole('staff');

    $ticketAdminStudent = User::factory()->create(['is_active' => true, 'type' => 'Student Staff']);
    $ticketAdminStudent->assignRole('student-staff');
    $ticketAdminStudent->givePermissionTo('assign-ticket');

    $plainStudent = User::factory()->create(['is_active' => true, 'type' => 'Student Staff']);
    $plainStudent->assignRole('student-staff');

    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);

    Ticket::factory()->open()->create([
        'user_id' => $reporter->id,
        'assigned_to' => null,
        'priority' => 'urgent',
        'title' => 'Tiket Masuk Belum Ada PIC',
    ]);

    foreach ([$unitHead, $staff, $ticketAdminStudent] as $recipient) {
        $this->actingAs($recipient)
            ->get(route('landing'))
            ->assertOk()
            ->assertSee('Tiket aktif yang perlu ditangani (1)');

        $this->actingAs($recipient)
            ->get(route('ticket.tasks'))
            ->assertOk()
            ->assertSee('headerAssignedBadge', false)
            ->assertSee('Belum Ditugaskan (1)')
            ->assertSee('1 belum ditugaskan');
    }

    // Plain student-staff without assign-ticket does NOT receive unassigned notifications
    $this->actingAs($plainStudent)
        ->get(route('landing'))
        ->assertOk()
        ->assertDontSee('Tiket aktif yang perlu ditangani');

    $this->actingAs($plainStudent)
        ->get(route('ticket.tasks'))
        ->assertOk()
        ->assertDontSee('headerAssignedBadge', false)
        ->assertDontSee('Belum Ditugaskan (1)');
});

test('deactivating a user clears their preferred_pic_id from service catalogs', function (): void {
    $superAdmin = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $superAdmin->assignRole('super-admin');

    $tech = User::factory()->create(['is_active' => true, 'can_be_pic' => true, 'type' => 'Staf']);
    $tech->assignRole('staff');

    $service = ServiceCatalog::create([
        'category' => 'Infra',
        'name' => 'Core Router',
        'sla_resolution_hours' => 4,
        'authority' => 'local',
        'is_active' => true,
        'preferred_pic_id' => $tech->id,
        'default_team_size' => 1,
    ]);

    $this->actingAs($superAdmin)
        ->patch(route('admin.users.toggle-status', $tech), ['status' => 'inactive'])
        ->assertSessionHasNoErrors();

    expect($tech->fresh()->is_active)->toBeFalse()
        ->and($service->fresh()->preferred_pic_id)->toBeNull();
});
