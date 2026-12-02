<?php

use App\Enums\RealtimeChannel;
use App\Events\PublicNetworkStatusUpdated;
use App\Models\AuditLog;
use App\Models\ServiceCatalog;
use App\Models\TicketMessage;
use App\Models\User;
use App\Services\PublicServiceHealthService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    PublicServiceHealthService::forgetCache();
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
});

test('public landing page is accessible to both guests and authenticated users', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Ada kendala IT?')
        ->assertSee('Lapor lewat Hotline.')
        ->assertSee('Portal Staf')
        ->assertSee('Semua Layanan Operasional')
        ->assertSee('Kenapa harus lewat WhatsApp?')
        ->assertSee('https://wa.me/message/GLS2FBCNLC52G1', false)
        ->assertSee('id="heroUptimeChart"', false)
        ->assertSee('id="networkTrendChart"', false)
        ->assertDontSee('dot-ok')
        ->assertDontSee('#0b1120')
        ->assertDontSee('#111827')
        ->assertDontSee('[NOMOR WA PuTI]')
        ->assertDontSee('[HARI & JAM LAYANAN]')
        ->assertDontSee('[GEDUNG / RUANG PuTI]')
        ->assertDontSee('[KEBIJAKAN')
        ->assertDontSee('SLA —');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('Buka Portal Staf')
        ->assertSee("localStorage.getItem('theme')", false)
        ->assertSee('bg-telkom-600', false)
        ->assertDontSee('<style>', false)
        ->assertDontSee('style="', false)
        ->assertDontSee('prefers-color-scheme: dark');

    $this->actingAs($user)
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('Landing Page')
        ->assertSee('href="'.route('landing').'"', false);
});

test('landing page disables WhatsApp buttons when wa_url is empty and encodes service templates when set', function () {
    config()->set('services.puti_hotline.wa_url', '');
    config()->set('services.puti_hotline.wa_number', '');
    PublicServiceHealthService::forgetCache();

    $this->get('/')
        ->assertOk()
        ->assertSee('Nomor WhatsApp belum dikonfigurasi')
        ->assertDontSee('https://wa.me/?text=');

    config()->set('services.puti_hotline.wa_url', 'https://wa.me/message/GLS2FBCNLC52G1');
    PublicServiceHealthService::forgetCache();

    ServiceCatalog::create([
        'category' => 'Jaringan & Internet',
        'name' => 'Wi-Fi Kampus (Eduroam / TelU-Guest)',
        'description' => 'Gagal login Eduroam, sinyal lemah, atau perangkat tidak tersambung.',
        'icon' => 'wifi',
        'authority' => 'local',
        'sla_resolution_hours' => 4,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $response = $this->get('/')->assertOk();

    $expectedBody = implode("\n", [
        'Halo PuTI, saya ingin melaporkan kendala.',
        '',
        'Layanan: Wi-Fi Kampus (Eduroam / TelU-Guest)',
        'Nama: [nama lengkap]',
        'NIM / NIP: [nomor]',
        'Lokasi: [gedung, lantai, ruang]',
        'Keterangan: [apa yang terjadi]',
        '',
        'Dikirim dari katalog layanan PuTI',
    ]);

    $response
        ->assertSee('https://wa.me/message/GLS2FBCNLC52G1?text='.rawurlencode($expectedBody), false)
        ->assertSee('rel="noopener noreferrer"', false)
        ->assertSee('aria-label="Chat admin PuTI tentang Wi-Fi Kampus (Eduroam / TelU-Guest)"', false)
        ->assertSee('wa.me/message/GLS2FBCNLC52G1');
});

test('landing page shows active service catalog items and hides inactive ones', function () {
    ServiceCatalog::create([
        'category' => 'Jaringan & Internet',
        'name' => 'Wi-Fi Gedung A',
        'description' => 'Dukungan konektivitas nirkabel Gedung A.',
        'icon' => 'wifi',
        'authority' => 'local',
        'sla_resolution_hours' => 4,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    ServiceCatalog::create([
        'category' => 'Jaringan & Internet',
        'name' => 'Layanan Arsip Nonaktif',
        'description' => 'Tidak boleh tampil di publik.',
        'icon' => 'archive',
        'authority' => 'local',
        'sla_resolution_hours' => 24,
        'is_active' => false,
        'sort_order' => 2,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Wi-Fi Gedung A')
        ->assertSee('SLA 4 jam')
        ->assertDontSee('Layanan Arsip Nonaktif');
});

test('landing page and snapshot reflect NING webhook states and broadcast sanitized public event', function () {
    config()->set('services.ning.webhook_secret', 'ning-secret-test');
    Event::fake([PublicNetworkStatusUpdated::class]);

    $staff = User::factory()->create([
        'name' => 'Teknisi Rahasia Internal',
        'type' => 'Staf',
        'is_active' => true,
    ]);
    $staff->assignRole('staff');

    // 1. HIGH_LATENCY_WARNING -> degraded
    $this->withHeader('X-Ning-Webhook-Secret', 'ning-secret-test')
        ->postJson('/api/v1/ning/webhook', [
            'event_type' => 'HIGH_LATENCY_WARNING',
            'device_name' => 'AP-Lt2-Labkom',
            'device_ip' => '10.20.30.40',
            'location' => 'Gedung A Lantai 2',
            'asset_code' => 'INV-2026-9999',
            'latency_ms' => 450,
            'incident_id' => 'NING-INC-101',
        ])
        ->assertCreated();

    Event::assertDispatched(PublicNetworkStatusUpdated::class, function (PublicNetworkStatusUpdated $event): bool {
        $payload = $event->broadcastWith();
        $channels = $event->broadcastOn();

        return $channels[0]->name === RealtimeChannel::PublicNetworkStatus->value
            && $payload['overall_status'] === 'degraded'
            && $payload['area'] === 'Gedung A Lantai 2'
            && ! array_key_exists('device_ip', $payload)
            && ! array_key_exists('ticket_number', $payload)
            && ! array_key_exists('asset_code', $payload);
    });

    $this->getJson('/status/snapshot')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.overall.status', 'degraded')
        ->assertJsonPath('data.active_advisories.0.area', 'Gedung A Lantai 2');

    // 2. OUTAGE_DETECTED -> outage, add internal note and verify zero leakage
    $outageResponse = $this->withHeader('X-Ning-Webhook-Secret', 'ning-secret-test')
        ->postJson('/api/v1/ning/webhook', [
            'event_type' => 'OUTAGE_DETECTED',
            'device_name' => 'SW-Core-GedungB',
            'device_ip' => '192.168.99.254',
            'location' => 'Gedung B Lantai 1 (192.168.99.254)',
            'asset_code' => 'INV-2026-8888',
            'incident_id' => 'NING-INC-202',
        ])
        ->assertCreated();

    $ticketId = $outageResponse->json('data.id');
    TicketMessage::create([
        'ticket_id' => $ticketId,
        'user_id' => $staff->id,
        'sender_type' => 'staff',
        'message' => 'CATATAN INTERNAL RAHASIA SWITCH',
        'is_internal' => true,
    ]);

    PublicServiceHealthService::forgetCache();

    $htmlResponse = $this->get('/')
        ->assertOk()
        ->assertSee('Gangguan Jaringan Terdeteksi')
        ->assertSee('Gedung B Lantai 1')
        ->assertDontSee('192.168.99.254')
        ->assertDontSee('10.20.30.40')
        ->assertDontSee('INV-2026-8888')
        ->assertDontSee('Teknisi Rahasia Internal')
        ->assertDontSee('CATATAN INTERNAL RAHASIA SWITCH');

    $snapshotJson = $this->getJson('/status/snapshot')
        ->assertOk()
        ->assertJsonPath('data.overall.status', 'outage');

    $rawSnapshot = $snapshotJson->getContent();
    expect($rawSnapshot)->not->toContain('192.168.99.254')
        ->and($rawSnapshot)->not->toContain('INV-2026-8888')
        ->and($rawSnapshot)->not->toContain('Teknisi Rahasia Internal')
        ->and($rawSnapshot)->not->toContain('CATATAN INTERNAL RAHASIA SWITCH')
        ->and($snapshotJson->json('data.updated_at'))->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/');

    // 3. DEVICE_RESTORED for both incidents -> operational
    $this->withHeader('X-Ning-Webhook-Secret', 'ning-secret-test')
        ->postJson('/api/v1/ning/webhook', [
            'event_type' => 'DEVICE_RESTORED',
            'device_name' => 'AP-Lt2-Labkom',
            'incident_id' => 'NING-INC-101',
        ])
        ->assertOk();

    $this->withHeader('X-Ning-Webhook-Secret', 'ning-secret-test')
        ->postJson('/api/v1/ning/webhook', [
            'event_type' => 'DEVICE_RESTORED',
            'device_name' => 'SW-Core-GedungB',
            'incident_id' => 'NING-INC-202',
        ])
        ->assertOk();

    $this->getJson('/status/snapshot')
        ->assertOk()
        ->assertJsonPath('data.overall.status', 'operational');
});

test('status snapshot endpoint enforces rate limiting', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->getJson('/status/snapshot')->assertOk();
    }

    $this->getJson('/status/snapshot')->assertStatus(429);
});

test('ticket create pre-fills validated category and service item from query string', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('ticket.create', [
            'category' => 'Jaringan & Internet',
            'service_item' => 'Wi-Fi Kampus (Eduroam / TelU-Guest)',
        ]))
        ->assertOk()
        ->assertViewHas('selectedCategory', 'Jaringan & Internet')
        ->assertViewHas('selectedServiceItem', 'Wi-Fi Kampus (Eduroam / TelU-Guest)');
});

test('admin can download service catalog CSV template', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('super-admin');

    $response = $this->actingAs($admin)
        ->get(route('admin.services.template'))
        ->assertOk();

    expect((string) $response->headers->get('content-type'))->toContain('text/csv');
    expect($response->streamedContent())->toContain('category,name,sla_resolution_hours,authority,icon,description,is_active,sort_order');
});

test('admin CSV import upserts case-insensitively, skips malformed rows, logs audit, and flushes cache', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('super-admin');

    ServiceCatalog::create([
        'category' => 'Jaringan & Internet',
        'name' => 'Wi-Fi Kampus',
        'sla_resolution_hours' => 12,
        'authority' => 'local',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    // Warm public landing cache
    $this->get('/')->assertOk()->assertSee('SLA 12 jam');

    $csvContent = implode("\n", [
        'category,name,sla_resolution_hours,authority,icon,description,is_active,sort_order',
        'jaringan & internet,wi-fi kampus,3,local,wifi,"Diperbarui lewat CSV",1,5',
        'Fasilitas & Lab IT,Peminjaman Perangkat AV,6,local,projector,"Layanan baru dari CSV",1,15',
        ',Baris Tanpa Kategori,4,local,wifi,"Harus dilewati",1,20',
        'Jaringan & Internet,SLA Tidak Valid,0,local,wifi,"Harus dilewati",1,25',
    ]);

    $file = UploadedFile::fake()->createWithContent('services.csv', "\xEF\xBB\xBF".$csvContent);

    $this->actingAs($admin)
        ->post(route('admin.services.import-csv'), ['file' => $file])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'services']))
        ->assertSessionHas('success', 'Import CSV layanan selesai: 1 baru, 1 diperbarui, 2 dilewati.');

    expect(ServiceCatalog::count())->toBe(2);
    expect(ServiceCatalog::where('name', 'wi-fi kampus')->value('sla_resolution_hours'))->toBe(3);
    expect(AuditLog::where('action', 'service_catalog.imported')->exists())->toBeTrue();

    // Cache flushed: updated SLA & new service appear immediately on /
    $this->get('/')
        ->assertOk()
        ->assertSee('SLA 3 jam')
        ->assertSee('Peminjaman Perangkat AV');
});

test('admin can bulk activate and deactivate services while non-admin receives 403', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('super-admin');

    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('staff');

    $svc1 = ServiceCatalog::create([
        'category' => 'Jaringan & Internet',
        'name' => 'Layanan Satu',
        'sla_resolution_hours' => 4,
        'is_active' => true,
    ]);
    $svc2 = ServiceCatalog::create([
        'category' => 'Jaringan & Internet',
        'name' => 'Layanan Dua',
        'sla_resolution_hours' => 8,
        'is_active' => true,
    ]);

    // Non-admin blocked
    $this->actingAs($staff)
        ->patch(route('admin.services.bulk-status'), [
            'ids' => [$svc1->id],
            'is_active' => false,
        ])
        ->assertStatus(403);

    // Warm cache
    $this->get('/')->assertOk()->assertSee('Layanan Satu')->assertSee('Layanan Dua');

    // Admin deactivates svc1 only
    $this->actingAs($admin)
        ->patch(route('admin.services.bulk-status'), [
            'ids' => [$svc1->id],
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'services']));

    expect($svc1->fresh()->is_active)->toBeFalse();
    expect($svc2->fresh()->is_active)->toBeTrue();
    expect(AuditLog::where('action', 'service_catalog.bulk_status_updated')->exists())->toBeTrue();

    // Immediately reflected on /
    $this->get('/')
        ->assertOk()
        ->assertDontSee('Layanan Satu')
        ->assertSee('Layanan Dua');

    // Admin re-activates svc1
    $this->actingAs($admin)
        ->patch(route('admin.services.bulk-status'), [
            'ids' => [$svc1->id],
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.master-data.index', ['tab' => 'services']));

    $this->get('/')
        ->assertOk()
        ->assertSee('Layanan Satu');
});
