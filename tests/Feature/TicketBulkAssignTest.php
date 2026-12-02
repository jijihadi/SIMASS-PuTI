<?php

use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    Permission::firstOrCreate(['name' => 'assign-ticket', 'guard_name' => 'web']);
    $superRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    $superRole->givePermissionTo('assign-ticket');

    $staffRole = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);

    $this->coordinator = User::factory()->create(['type' => 'Staf', 'is_active' => true]);
    $this->coordinator->assignRole('super-admin');

    $this->technician = User::factory()->create(['type' => 'Staf', 'is_active' => true]);
    $this->technician->assignRole($staffRole);

    $studentStaffRole = Role::firstOrCreate(['name' => 'student-staff', 'guard_name' => 'web']);
    $this->unauthorizedStaff = User::factory()->create(['type' => 'Student Staff', 'is_active' => true]);
    $this->unauthorizedStaff->assignRole($studentStaffRole);
});

test('unauthorized staff receives 403 on bulk ticket assignment', function () {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open->value]);

    $this->actingAs($this->unauthorizedStaff)
        ->post(route('ticket.bulk-assign'), [
            'ticket_ids' => [$ticket->id],
            'assigned_to' => $this->technician->id,
        ])
        ->assertStatus(403);
});

test('authorized coordinator can bulk assign open tickets, skips final and already-assigned tickets, and writes plain system messages', function () {
    $openTicket = Ticket::factory()->create(['status' => TicketStatus::Open->value, 'assigned_to' => null]);
    $alreadyAssigned = Ticket::factory()->create(['status' => TicketStatus::InProgress->value, 'assigned_to' => $this->technician->id]);
    $finishedTicket = Ticket::factory()->create(['status' => TicketStatus::Finished->value, 'assigned_to' => null]);

    $this->actingAs($this->coordinator)
        ->post(route('ticket.bulk-assign'), [
            'ticket_ids' => [$openTicket->id, $alreadyAssigned->id, $finishedTicket->id],
            'assigned_to' => $this->technician->id,
        ])
        ->assertRedirect();

    expect($openTicket->fresh()->assigned_to)->toBe($this->technician->id)
        ->and($finishedTicket->fresh()->assigned_to)->toBeNull()
        ->and(TicketMessage::where('ticket_id', $openTicket->id)->where('sender_type', 'system')->count())->toBe(1)
        ->and(TicketMessage::where('ticket_id', $alreadyAssigned->id)->where('sender_type', 'system')->count())->toBe(0)
        ->and(AuditLog::where('action', 'ticket.bulk_assigned')->exists())->toBeTrue();
});
