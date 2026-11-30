<?php

use App\Events\TicketCreated;
use App\Events\TicketStatusUpdated;
use App\Models\Ticket;
use Illuminate\Broadcasting\PrivateChannel;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    config([
        'services.luna.api_key' => 'test-secret-luna-key',
        'broadcasting.connections.reverb.key' => 'test-reverb-key',
        'broadcasting.connections.reverb.secret' => 'test-reverb-secret',
    ]);
});

/** @param  list<PrivateChannel>  $channels */
function lunaRealtimeChannelNames(array $channels): array
{
    return array_map(fn (PrivateChannel $c): string => $c->name, $channels);
}

test('tiket whatsapp_luna ikut disiarkan ke private-luna.tickets', function () {
    $ticket = Ticket::factory()->create(['source_channel' => 'whatsapp_luna']);

    expect(lunaRealtimeChannelNames((new TicketCreated($ticket))->broadcastOn()))->toContain('private-luna.tickets');
    expect(lunaRealtimeChannelNames((new TicketStatusUpdated($ticket))->broadcastOn()))->toContain('private-luna.tickets');
});

test('tiket web tidak disiarkan ke private-luna.tickets', function () {
    $ticket = Ticket::factory()->create(['source_channel' => 'web']);

    expect(lunaRealtimeChannelNames((new TicketCreated($ticket))->broadcastOn()))->not->toContain('private-luna.tickets');
    expect(lunaRealtimeChannelNames((new TicketStatusUpdated($ticket))->broadcastOn()))->not->toContain('private-luna.tickets');
});

test('auth realtime luna menolak tanpa api key', function () {
    $this->postJson('/api/v1/luna/realtime/auth', [
        'socket_id' => '123.456',
        'channel_name' => 'private-luna.tickets',
    ])->assertStatus(401);
});

test('auth realtime luna hanya menandatangani private-luna.tickets', function () {
    $this->withToken('test-secret-luna-key')
        ->postJson('/api/v1/luna/realtime/auth', [
            'socket_id' => '123.456',
            'channel_name' => 'private-noc.tickets',
        ])->assertStatus(403);
});

test('auth realtime luna menolak socket_id tidak valid', function () {
    $this->withToken('test-secret-luna-key')
        ->postJson('/api/v1/luna/realtime/auth', [
            'socket_id' => 'bukan-socket',
            'channel_name' => 'private-luna.tickets',
        ])->assertStatus(422);
});

test('auth realtime luna mengembalikan tanda tangan protokol pusher', function () {
    $expected = 'test-reverb-key:'.hash_hmac('sha256', '123.456:private-luna.tickets', 'test-reverb-secret');

    $this->withToken('test-secret-luna-key')
        ->postJson('/api/v1/luna/realtime/auth', [
            'socket_id' => '123.456',
            'channel_name' => 'private-luna.tickets',
        ])
        ->assertOk()
        ->assertExactJson(['auth' => $expected]);
});
