<?php

use App\Enums\TicketStatus;
use App\Models\Presence;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
test('assign-ticket permission is seeded on super-admin and unit-head but not staff, student-staff, or user, and exposed under e-Ticket PuTI', function (): void {
    expect(Permission::where('name', 'assign-ticket')->exists())->toBeTrue();

    expect(Role::findByName('super-admin')->hasPermissionTo('assign-ticket'))->toBeTrue();
    expect(Role::findByName('unit-head')->hasPermissionTo('assign-ticket'))->toBeTrue();
    expect(Role::findByName('staff')->hasPermissionTo('assign-ticket'))->toBeFalse();

    $studentStaffRole = Role::firstOrCreate(['name' => 'student-staff', 'guard_name' => 'web']);
    $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
    expect($studentStaffRole->hasPermissionTo('assign-ticket'))->toBeFalse();
    expect($userRole->hasPermissionTo('assign-ticket'))->toBeFalse();

    $admin = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $admin->assignRole('super-admin');

    $target = User::factory()->create(['is_active' => true, 'type' => 'Student Staff']);

    $this->actingAs($admin)
        ->get(route('role-permission.edit', $target))
        ->assertOk()
        ->assertSee('e-Ticket PuTI')
        ->assertSee('Tugaskan Teknisi Tiket');
});

test('user with assign-ticket permission can assign, reassign, and unassign technician with system logs', function (): void {
    $coordinator = User::factory()->create(['is_active' => true, 'type' => 'Staf', 'name' => 'Koordinator PuTI']);
    $coordinator->assignRole('unit-head');

    $techA = User::factory()->create(['is_active' => true, 'type' => 'Staf', 'name' => 'Teknisi Alpha']);
    $techB = User::factory()->create(['is_active' => true, 'type' => 'Staf', 'name' => 'Teknisi Beta']);

    Presence::create([
        'user_id' => $techB->id,
        'tanggal' => now()->toDateString(),
        'jam_masuk' => '08:00:00',
        'hari' => 'Senin',
    ]);

    $ticket = Ticket::factory()->open()->create([
        'assigned_to' => null,
    ]);

    // 1. Assign to Tech A
    $this->actingAs($coordinator)
        ->patch(route('ticket.assign', $ticket), [
            'assigned_to' => $techA->id,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($ticket->fresh()->assigned_to)->toBe($techA->id);
    expect(TicketMessage::where('ticket_id', $ticket->id)
        ->where('sender_type', 'system')
        ->where('message', 'like', '%Teknisi Alpha%')
        ->exists())->toBeTrue();

    // 2. Reassign from Tech A to Tech B
    $this->actingAs($coordinator)
        ->patch(route('ticket.assign', $ticket), [
            'assigned_to' => $techB->id,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($ticket->fresh()->assigned_to)->toBe($techB->id);
    expect(TicketMessage::where('ticket_id', $ticket->id)
        ->where('sender_type', 'system')
        ->where('message', 'like', '%dialihkan dari **Teknisi Alpha** kepada **Teknisi Beta**%')
        ->exists())->toBeTrue();

    // 3. Unassign
    $this->actingAs($coordinator)
        ->patch(route('ticket.assign', $ticket), [
            'assigned_to' => null,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($ticket->fresh()->assigned_to)->toBeNull();
    expect(TicketMessage::where('ticket_id', $ticket->id)
        ->where('sender_type', 'system')
        ->where('message', 'like', '%dilepas%')
        ->exists())->toBeTrue();
});

test('users without assign-ticket permission receive 403 and do not see manual assign form', function (): void {
    $studentStaffRole = Role::firstOrCreate(['name' => 'student-staff', 'guard_name' => 'web']);
    $studentStaff = User::factory()->create(['is_active' => true, 'type' => 'Student Staff']);
    $studentStaff->assignRole($studentStaffRole);

    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);
    $tech = User::factory()->create(['is_active' => true, 'type' => 'Staf']);

    $ticket = Ticket::factory()->open()->create([
        'user_id' => $reporter->id,
        'assigned_to' => null,
    ]);

    $plainStaff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $plainStaff->assignRole('staff');

    // Student staff without direct assign-ticket permission or PIC -> 403 & form hidden
    $this->actingAs($studentStaff)
        ->patch(route('ticket.assign', $ticket), ['assigned_to' => $tech->id])
        ->assertForbidden();

    $this->actingAs($studentStaff)
        ->get(route('ticket.show', $ticket))
        ->assertOk()
        ->assertDontSee('Penugasan Teknisi (PIC)');

    // Regular staff who is not PIC and has no assign-ticket permission -> 403 & form hidden
    $this->actingAs($plainStaff)
        ->patch(route('ticket.assign', $ticket), ['assigned_to' => $tech->id])
        ->assertForbidden();

    $this->actingAs($plainStaff)
        ->get(route('ticket.show', $ticket))
        ->assertOk()
        ->assertDontSee('Penugasan Teknisi (PIC)');

    // Regular reporter -> 403
    $this->actingAs($reporter)
        ->patch(route('ticket.assign', $ticket), ['assigned_to' => $tech->id])
        ->assertForbidden();

    // Grant direct permission to student-staff -> now allowed!
    $studentStaff->givePermissionTo('assign-ticket');

    $this->actingAs($studentStaff)
        ->patch(route('ticket.assign', $ticket), ['assigned_to' => $tech->id])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($ticket->fresh()->assigned_to)->toBe($tech->id);
});

test('manual assignment rejects non-staff, inactive technician, and finalized tickets', function (): void {
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $staff->assignRole('unit-head');

    $mahasiswa = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);
    $inactiveTech = User::factory()->create(['is_active' => false, 'type' => 'Staf']);
    $activeTech = User::factory()->create(['is_active' => true, 'type' => 'Staf']);

    $openTicket = Ticket::factory()->open()->create(['assigned_to' => null]);

    $this->actingAs($staff)
        ->patch(route('ticket.assign', $openTicket), ['assigned_to' => $mahasiswa->id])
        ->assertSessionHasErrors('assigned_to');

    $this->actingAs($staff)
        ->patch(route('ticket.assign', $openTicket), ['assigned_to' => $inactiveTech->id])
        ->assertSessionHasErrors('assigned_to');

    $finishedTicket = Ticket::factory()->create([
        'status' => TicketStatus::Finished->value,
        'assigned_to' => $activeTech->id,
    ]);

    $this->actingAs($staff)
        ->patch(route('ticket.assign', $finishedTicket), ['assigned_to' => $staff->id])
        ->assertSessionHasErrors('assigned_to');
});

test('chat replies are locked until ticket is assigned except reporter clarification, and unlock after assignment', function (): void {
    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa', 'name' => 'Pelapor Kampus']);
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf', 'name' => 'Teknisi PIC']);
    $staff->assignRole('unit-head');

    $unassignedTicket = Ticket::factory()->open()->create([
        'user_id' => $reporter->id,
        'assigned_to' => null,
        'scope' => 'internal_surabaya',
    ]);

    // Locked for both reporter and staff before assignment
    $this->actingAs($reporter)
        ->post(route('ticket.reply', $unassignedTicket), ['message' => 'Halo apakah sudah dikerjakan?'])
        ->assertSessionHasErrors('message');

    $this->actingAs($staff)
        ->post(route('ticket.reply', $unassignedTicket), ['message' => 'Kami cek ya'])
        ->assertSessionHasErrors('message');

    $this->actingAs($reporter)
        ->get(route('ticket.show', $unassignedTicket))
        ->assertOk()
        ->assertSee('Percakapan Belum Tersedia');

    // Assign technician -> chat unlocks for both sides
    $this->actingAs($staff)
        ->patch(route('ticket.assign', $unassignedTicket), ['assigned_to' => $staff->id])
        ->assertRedirect();

    $this->actingAs($reporter)
        ->post(route('ticket.reply', $unassignedTicket), ['message' => 'Halo teknisi, kendala masih berlanjut.'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($staff)
        ->post(route('ticket.reply', $unassignedTicket), ['message' => 'Siap, saya segera menuju lokasi.'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(TicketMessage::where('ticket_id', $unassignedTicket->id)->where('sender_type', 'user')->count())->toBe(1);
    expect(TicketMessage::where('ticket_id', $unassignedTicket->id)->where('sender_type', 'staff')->count())->toBe(1);
});

test('complaint card renders description and Luna AI with formatted bold while keeping them out of chat thread, and staff-reporter replies as user', function (): void {
    $staffReporter = User::factory()->create(['is_active' => true, 'type' => 'Staf', 'name' => 'Staf Pelapor']);
    $assignee = User::factory()->create(['is_active' => true, 'type' => 'Staf', 'name' => 'Teknisi Penangan']);

    $ticket = Ticket::factory()->create([
        'user_id' => $staffReporter->id,
        'assigned_to' => $assignee->id,
        'title' => 'Akun SSO Terkunci',
        'description' => 'Akun iGracias saya terkunci sejak pagi hari ini.',
        'authority' => 'central',
        'scope' => 'escalated_central',
        'status' => TicketStatus::Redirected->value,
    ]);

    // Initial complaint message + Luna AI triage message (same as store())
    TicketMessage::create([
        'ticket_id' => $ticket->id,
        'user_id' => $staffReporter->id,
        'sender_type' => 'user',
        'message' => $ticket->description,
    ]);

    TicketMessage::create([
        'ticket_id' => $ticket->id,
        'user_id' => null,
        'sender_type' => 'ai_luna',
        'message' => 'Halo! Saya **Luna AI** dari PuTI Surabaya. Laporan tercatat dengan nomor **TIC-202611-0001**.',
    ]);

    $response = $this->actingAs($staffReporter)
        ->get(route('ticket.show', $ticket))
        ->assertOk()
        ->assertSee('Detail Keluhan & Laporan', false)
        ->assertSee('Analisis & Respon Awal Luna AI', false)
        ->assertSee('<strong>Luna AI</strong>', false)
        ->assertDontSee('**Luna AI**', false)
        ->assertSee('Percakapan Pelapor & Teknisi', false)
        ->assertSee('0 aktivitas', false);

    // Realtime JS mencari elemen ini lewat id; hilang = thread live & presence mati diam-diam.
    foreach (['ticketMessageCount', 'ticketPresenceBar', 'ticketPresenceChips', 'ticketStaffCollisionWarning', 'ticketThreadContainer', 'ticketTypingIndicator', 'ticketTypingText'] as $id) {
        $response->assertSee('id="'.$id.'"', false);
    }

    // Staff who is the ticket reporter (and not the assignee) replies publicly -> stored as 'user'
    $this->actingAs($staffReporter)
        ->post(route('ticket.reply', $ticket), [
            'message' => 'Mohon update progres koordinasi ke pusat ya.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $latestUserMsg = TicketMessage::where('ticket_id', $ticket->id)->latest('id')->first();
    expect($latestUserMsg->sender_type)->toBe('user');

    // Assignee replies -> stored as 'staff'
    $this->actingAs($assignee)
        ->post(route('ticket.reply', $ticket), [
            'message' => 'Baik, sedang kami eskalasikan ke tim pusat.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $latestStaffMsg = TicketMessage::where('ticket_id', $ticket->id)->latest('id')->first();
    expect($latestStaffMsg->sender_type)->toBe('staff');
});

test('soft-deleted technicians cannot be assigned and unassigning a soft-deleted assignee works cleanly', function (): void {
    $coordinator = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $coordinator->assignRole('unit-head');

    $deletedTech = User::factory()->create(['is_active' => true, 'type' => 'Staf', 'name' => 'Eks Teknisi']);
    $ticket = Ticket::factory()->open()->create(['assigned_to' => $deletedTech->id]);
    $deletedTech->delete();

    // Cannot assign to soft-deleted user
    $this->actingAs($coordinator)
        ->patch(route('ticket.assign', $ticket), ['assigned_to' => $deletedTech->id])
        ->assertSessionHasErrors('assigned_to');

    // Ticket with soft-deleted assignee treats chat as locked until reassigned
    $this->actingAs($coordinator)
        ->post(route('ticket.reply', $ticket), ['message' => 'Tes setelah akun dihapus'])
        ->assertSessionHasErrors('message');

    // Unassigning soft-deleted assignee succeeds with clean system log
    $this->actingAs($coordinator)
        ->patch(route('ticket.assign', $ticket), ['assigned_to' => null])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($ticket->fresh()->assigned_to)->toBeNull();
    expect(TicketMessage::where('ticket_id', $ticket->id)
        ->where('sender_type', 'system')
        ->where('message', 'like', '%Eks Teknisi%')
        ->exists())->toBeTrue();
});

test('double-tapped identical replies within 10 seconds are deduplicated and formatted_message escapes XSS cleanly', function (): void {
    $reporter = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);
    $tech = User::factory()->create(['is_active' => true, 'type' => 'Staf']);

    $ticket = Ticket::factory()->inProgress()->create([
        'user_id' => $reporter->id,
        'assigned_to' => $tech->id,
    ]);

    $this->actingAs($reporter)
        ->post(route('ticket.reply', $ticket), ['message' => 'Tolong segera dicek ya.'])
        ->assertRedirect();

    $this->actingAs($reporter)
        ->post(route('ticket.reply', $ticket), ['message' => 'Tolong segera dicek ya.'])
        ->assertRedirect();

    expect(TicketMessage::where('ticket_id', $ticket->id)->where('sender_type', 'user')->count())->toBe(1);

    $xssMessage = TicketMessage::create([
        'ticket_id' => $ticket->id,
        'user_id' => $reporter->id,
        'sender_type' => 'user',
        'message' => "<script>alert(1)</script> **aman**\n**tidak-ditutup\nbaris baru",
    ]);

    $formatted = (string) $xssMessage->formattedMessage();
    expect($formatted)
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->toContain('**aman**')
        ->toContain('**tidak-ditutup<br />')
        ->not->toContain('<script>');

    $sysMessage = TicketMessage::create([
        'ticket_id' => $ticket->id,
        'user_id' => $tech->id,
        'sender_type' => 'system',
        'message' => '<script>alert(1)</script> **aman**',
    ]);

    expect((string) $sysMessage->formattedMessage())
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->toContain('<strong>aman</strong>')
        ->not->toContain('<script>');
});
