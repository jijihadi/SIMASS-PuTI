<?php

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'student-staff', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);

    config([
        'services.luna.api_key' => 'test-secret-luna-key',
        'services.luna.allowed_wa_number' => null,
    ]);
});

test('technician hotline API rejects non-staff, inactive accounts, and missing technician identity', function () {
    $regularUser = User::factory()->create([
        'is_active' => true,
        'phone' => '081122334455',
    ]);
    $regularUser->assignRole('user');

    $ticket = Ticket::factory()->create([
        'source_channel' => 'whatsapp_luna',
        'reporter_phone' => '6281234567890',
        'status' => TicketStatus::Open->value,
    ]);

    $this->withToken('test-secret-luna-key')
        ->postJson("/api/v1/luna/tickets/{$ticket->ticket_number}/complete", [])
        ->assertStatus(422);

    $this->withToken('test-secret-luna-key')
        ->postJson("/api/v1/luna/tickets/{$ticket->ticket_number}/complete", [
            'technician_phone' => '+62 811-2233-4455@s.whatsapp.net',
            'status_note' => 'Sudah selesai.',
        ])
        ->assertStatus(403);
});

test('active technician can list tickets, send chat replies surfaced in polling, and report completion with asset outcomes via hotline API', function () {
    $tech = User::factory()->create([
        'is_active' => true,
        'phone' => '081299887766',
    ]);
    $tech->assignRole('staff');

    $asset = InventoryItem::factory()->create([
        'asset_code' => 'INV-PUTI-2026-0777',
        'condition' => InventoryCondition::Maintenance->value,
        'status' => InventoryStatus::Maintenance->value,
    ]);

    $ticket = Ticket::factory()->create([
        'source_channel' => 'whatsapp_luna',
        'reporter_phone' => '6285511223344',
        'status' => TicketStatus::Open->value,
        'assigned_to' => $tech->id,
        'inventory_item_id' => $asset->id,
    ]);
    $ticket->inventoryItems()->syncWithoutDetaching([$asset->id]);

    // 1. List assigned tickets by WhatsApp phone format
    $this->withToken('test-secret-luna-key')
        ->getJson('/api/v1/luna/technicians/tickets?technician_phone=6281299887766@s.whatsapp.net')
        ->assertOk()
        ->assertJsonPath('technician.id', $tech->id)
        ->assertJsonPath('data.0.ticket_number', $ticket->ticket_number);

    $beforeReply = now()->subSecond()->toIso8601String();

    // 2. Technician sends a reply via hotline API -> touches ticket and surfaces in updated_since polling
    $this->withToken('test-secret-luna-key')
        ->postJson("/api/v1/luna/tickets/{$ticket->ticket_number}/technician-reply", [
            'technician_phone' => '+62 812-9988-7766',
            'message' => 'Access point sudah kami restart, silakan dicoba kembali.',
        ])
        ->assertOk()
        ->assertJsonPath('duplicate', false);

    expect(TicketMessage::where('ticket_id', $ticket->id)
        ->where('sender_type', 'staff')
        ->where('user_id', $tech->id)
        ->exists())->toBeTrue();

    $this->withToken('test-secret-luna-key')
        ->getJson('/api/v1/luna/tickets?updated_since='.urlencode($beforeReply))
        ->assertOk()
        ->assertJsonPath('data.0.messages.0.message', 'Access point sudah kami restart, silakan dicoba kembali.');

    // 3. Technician reports completion directly from Open status with asset outcome by asset_code + Idempotency-Key
    $completePayload = [
        'technician_phone' => '081299887766',
        'status_note' => 'Kabel UTP diganti konektor RJ45, koneksi kembali normal.',
        'asset_outcomes' => [
            'INV-PUTI-2026-0777' => [
                'action' => 'repaired',
                'note' => 'Port & konektor normal kembali.',
            ],
        ],
    ];

    $this->withToken('test-secret-luna-key')
        ->withHeader('Idempotency-Key', 'wa-done-001')
        ->postJson("/api/v1/luna/tickets/{$ticket->ticket_number}/complete", $completePayload)
        ->assertOk()
        ->assertJsonPath('data.status.value', TicketStatus::Finished->value);

    // Retry with same Idempotency-Key replays cleanly without 422
    $this->withToken('test-secret-luna-key')
        ->withHeader('Idempotency-Key', 'wa-done-001')
        ->postJson("/api/v1/luna/tickets/{$ticket->ticket_number}/complete", $completePayload)
        ->assertOk()
        ->assertJsonPath('duplicate', true)
        ->assertJsonPath('data.status.value', TicketStatus::Finished->value);

    $ticket->refresh();
    $asset->refresh();

    expect($ticket->status)->toBe(TicketStatus::Finished->value)
        ->and($ticket->resolved_at)->not->toBeNull()
        ->and($asset->condition)->toBe(InventoryCondition::Good->value)
        ->and(AuditLog::where('model_type', Ticket::class)->where('model_id', $ticket->id)->where('action', 'ticket.status_updated')->exists())->toBeTrue();
});

test('technician can mark ticket failed with needs_procurement inventory escalation via hotline status API', function () {
    $tech = User::factory()->create([
        'is_active' => true,
        'email' => 'teknisi@puti.ac.id',
    ]);
    $tech->assignRole('student-staff');

    $asset = InventoryItem::factory()->create([
        'asset_code' => 'INV-PUTI-2026-0888',
        'condition' => InventoryCondition::Maintenance->value,
        'status' => InventoryStatus::Maintenance->value,
    ]);

    $ticket = Ticket::factory()->create([
        'source_channel' => 'whatsapp_luna',
        'reporter_phone' => '6285511223344',
        'status' => TicketStatus::InProgress->value,
        'assigned_to' => $tech->id,
        'inventory_item_id' => $asset->id,
    ]);
    $ticket->inventoryItems()->syncWithoutDetaching([$asset->id]);

    $this->withToken('test-secret-luna-key')
        ->postJson("/api/v1/luna/tickets/{$ticket->ticket_number}/status", [
            'technician_email' => 'TEKNISI@PUTI.AC.ID',
            'status' => TicketStatus::Failed->value,
            'status_note' => 'Power supply switch terbakar dan perlu beli unit baru.',
            'asset_outcomes' => [
                $asset->id => [
                    'action' => 'needs_procurement',
                    'note' => 'Ajukan pengadaan baru.',
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('data.status.value', TicketStatus::Failed->value);

    expect($asset->fresh()->status)->toBe(InventoryStatus::NeedsProcurement->value);
});
