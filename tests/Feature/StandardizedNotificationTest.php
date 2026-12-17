<?php

use App\Enums\NotificationCategory;
use App\Enums\NotificationSeverity;
use App\Events\UserNotificationBroadcasted;
use App\Models\Ticket;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/** @var TestCase $this */
test('NotificationService stores a standardized notification and broadcasts to private user channel', function (): void {
    Event::fake([UserNotificationBroadcasted::class]);

    $user = User::factory()->create(['is_active' => true]);
    $service = app(NotificationService::class);

    $stored = $service->sendToUser(
        user: $user,
        category: NotificationCategory::Maintenance,
        severity: NotificationSeverity::Urgent,
        title: 'Jadwal Maintenance Terlambat',
        body: 'Perawatan Lab Komputer 1 melewati batas waktu.',
        url: '/inventory/maintenances',
        actionLabel: 'Buka Jadwal',
        dedupeKey: 'maint-overdue-1',
        meta: ['schedule_id' => 1],
    );

    expect($stored)->not->toBeNull();
    expect($user->notifications()->count())->toBe(1);
    expect($stored->data['category'])->toBe('maintenance')
        ->and($stored->data['severity'])->toBe('urgent')
        ->and($stored->data['title'])->toBe('Jadwal Maintenance Terlambat')
        ->and($stored->data['url'])->toBe('/inventory/maintenances')
        ->and($stored->data['dedupe_key'])->toBe('maint-overdue-1');

    Event::assertDispatched(UserNotificationBroadcasted::class, function (UserNotificationBroadcasted $event) use ($user, $stored): bool {
        $channels = array_map(
            static fn (PrivateChannel $ch): string => $ch->name,
            $event->broadcastOn(),
        );
        $payload = $event->broadcastWith();

        return $event->broadcastAs() === 'user.notification.created'
            && in_array("private-user.{$user->id}", $channels, true)
            && $payload['unread_count'] === 1
            && $payload['notification']['id'] === (string) $stored->id
            && $payload['notification']['severity'] === 'urgent';
    });
});

test('NotificationService suppresses duplicate dedupe_key within cooldown and allows after cooldown or different key', function (): void {
    Event::fake([UserNotificationBroadcasted::class]);

    $user = User::factory()->create(['is_active' => true]);
    $service = app(NotificationService::class);

    $first = $service->sendToUser(
        user: $user,
        category: NotificationCategory::Maintenance,
        severity: NotificationSeverity::Warning,
        title: 'Pengingat Rutin',
        body: 'Jadwal akan jatuh tempo.',
        dedupeKey: 'schedule-9-upcoming',
        cooldownHours: 24,
    );

    $duplicate = $service->sendToUser(
        user: $user,
        category: NotificationCategory::Maintenance,
        severity: NotificationSeverity::Warning,
        title: 'Pengingat Rutin',
        body: 'Jadwal akan jatuh tempo.',
        dedupeKey: 'schedule-9-upcoming',
        cooldownHours: 24,
    );

    $differentKey = $service->sendToUser(
        user: $user,
        category: NotificationCategory::Maintenance,
        severity: NotificationSeverity::Urgent,
        title: 'Pengingat Terlambat',
        body: 'Jadwal sudah terlambat.',
        dedupeKey: 'schedule-9-overdue',
        cooldownHours: 24,
    );

    expect($first)->not->toBeNull()
        ->and($duplicate)->toBeNull()
        ->and($differentKey)->not->toBeNull()
        ->and($user->notifications()->count())->toBe(2);

    // Backdate existing notifications past the 24-hour cooldown window
    $user->notifications()->update(['created_at' => now()->subHours(25)]);

    $afterCooldown = $service->sendToUser(
        user: $user,
        category: NotificationCategory::Maintenance,
        severity: NotificationSeverity::Warning,
        title: 'Pengingat Rutin Ulang',
        body: 'Pengingat setelah cooldown.',
        dedupeKey: 'schedule-9-upcoming',
        cooldownHours: 24,
    );

    expect($afterCooldown)->not->toBeNull()
        ->and($user->notifications()->count())->toBe(3);
});

test('NotificationService sendToUsers deduplicates user IDs and skips inactive users', function (): void {
    Event::fake([UserNotificationBroadcasted::class]);

    $activeUser = User::factory()->create(['is_active' => true]);
    $inactiveUser = User::factory()->create(['is_active' => false]);
    $service = app(NotificationService::class);

    $sent = $service->sendToUsers(
        users: [$activeUser, $activeUser, $inactiveUser],
        category: NotificationCategory::Ticket,
        severity: NotificationSeverity::Info,
        title: 'Tiket Baru',
        body: 'Ada tiket baru.',
    );

    expect($sent)->toHaveCount(1)
        ->and($activeUser->notifications()->count())->toBe(1)
        ->and($inactiveUser->notifications()->count())->toBe(0);
});

test('notification endpoints require authentication and enforce owner-only read access', function (): void {
    Event::fake([UserNotificationBroadcasted::class]);

    $this->get('/notifications')->assertRedirect('/inside');
    $this->post('/notifications/read-all')->assertRedirect('/inside');

    $owner = User::factory()->create(['is_active' => true]);
    $otherUser = User::factory()->create(['is_active' => true]);
    $service = app(NotificationService::class);

    $ownerNotif = $service->sendToUser(
        user: $owner,
        category: NotificationCategory::Inventory,
        severity: NotificationSeverity::Info,
        title: 'Aset Baru',
        body: 'Aset berhasil ditambahkan.',
        url: '/inventory',
    );
    $otherNotif = $service->sendToUser(
        user: $otherUser,
        category: NotificationCategory::System,
        severity: NotificationSeverity::Warning,
        title: 'Notifikasi Lain',
        body: 'Milik pengguna lain.',
    );

    // Owner sees only their own notifications
    $this->actingAs($owner)
        ->getJson(route('notifications.index'))
        ->assertOk()
        ->assertJsonPath('unread_count', 1)
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.id', (string) $ownerNotif->id);

    // Anti-IDOR: another user cannot mark owner's notification as read
    $this->actingAs($otherUser)
        ->patchJson(route('notifications.read', $ownerNotif->id))
        ->assertNotFound();

    expect($ownerNotif->fresh()->read_at)->toBeNull();

    // Owner can mark their own notification read
    $this->actingAs($owner)
        ->patchJson(route('notifications.read', $ownerNotif->id))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('unread_count', 0);

    expect($ownerNotif->fresh()->read_at)->not->toBeNull();
    expect($otherNotif->fresh()->read_at)->toBeNull();
});

test('mark-all-read only updates the authenticated user notifications', function (): void {
    Event::fake([UserNotificationBroadcasted::class]);

    $owner = User::factory()->create(['is_active' => true]);
    $otherUser = User::factory()->create(['is_active' => true]);
    $service = app(NotificationService::class);

    $service->sendToUser($owner, NotificationCategory::Maintenance, NotificationSeverity::Warning, 'N1', 'Body 1', dedupeKey: 'k1');
    $service->sendToUser($owner, NotificationCategory::Maintenance, NotificationSeverity::Urgent, 'N2', 'Body 2', dedupeKey: 'k2');
    $otherNotif = $service->sendToUser($otherUser, NotificationCategory::Ticket, NotificationSeverity::Info, 'N3', 'Body 3', dedupeKey: 'k3');

    $this->actingAs($owner)
        ->postJson(route('notifications.read-all'))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('updated', 2)
        ->assertJsonPath('unread_count', 0);

    expect($owner->unreadNotifications()->count())->toBe(0)
        ->and($otherNotif->fresh()->read_at)->toBeNull();
});

test('portal and app navbar render unified notification bell with persisted unread alerts', function (): void {
    Event::fake([UserNotificationBroadcasted::class]);

    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $service = app(NotificationService::class);

    $service->sendToUser(
        user: $staff,
        category: NotificationCategory::Maintenance,
        severity: NotificationSeverity::Urgent,
        title: 'Audit Bell Persistence',
        body: 'Persisted notification survives page reload.',
        url: '/inventory/maintenances',
    );

    Ticket::factory()->open()->create([
        'user_id' => $staff->id,
        'assigned_to' => $staff->id,
        'title' => 'Assigned Ticket In Bell',
    ]);

    $this->actingAs($staff)
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('data-notification-bell', false)
        ->assertSee('data-ticket-count="1"', false)
        ->assertSee('Assigned Ticket In Bell')
        ->assertSee('Audit Bell Persistence');

    $this->actingAs($staff)
        ->get(route('profile'))
        ->assertOk()
        ->assertSee('data-notification-bell', false)
        ->assertSee('data-ticket-count="1"', false)
        ->assertSee('Assigned Ticket In Bell')
        ->assertSee('Audit Bell Persistence');
});
