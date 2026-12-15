<?php

use App\Enums\ProcurementDocType;
use App\Enums\ProcurementStatus;
use App\Enums\RfqInviteStatus;
use App\Models\InventoryDocumentTemplate;
use App\Models\InventoryProcurement;
use App\Models\InventoryRfqInvite;
use App\Models\User;
use App\Services\ProcurementRfqService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'unit-head', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);

    foreach (['view-inventory', 'manage-inventory'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
});

function createApprovedProcurementWithRab(User $staff, User $unitHead): InventoryProcurement
{
    $proc = InventoryProcurement::create([
        'procurement_code' => InventoryProcurement::generateProcurementCode(),
        'title' => 'Pengadaan Switch Core Kampus',
        'type' => 'new_procurement',
        'status' => ProcurementStatus::Approved->value,
        'pic_user_id' => $staff->id,
        'created_by' => $staff->id,
        'approved_by' => $unitHead->id,
        'approved_at' => now(),
        'budget_ceiling' => 88888888,
    ]);

    $rfqService = app(ProcurementRfqService::class);
    $schema = InventoryDocumentTemplate::defaultRabSchema();
    $doc = $rfqService->saveDynamicDocument(
        procurement: $proc,
        docType: ProcurementDocType::Rab,
        title: 'RAB Rahasia Internal',
        schema: $schema,
        rows: [
            [
                'uraian' => 'Core Switch 48 Port L3',
                'spesifikasi' => '48x 1G + 4x 10G SFP+',
                'qty' => 2,
                'satuan' => 'Unit',
                'harga_satuan_modal' => 24567890,
                'markup_pct' => 17,
            ],
        ],
        summaryRules: $schema['summary_rules'],
        userId: $staff->id,
    );

    $rfqService->freezeRabSnapshot($proc, $doc, $staff->id);

    return $proc->fresh(['rabSnapshots']);
}

test('public RFQ page and CSV hide internal modal, markup formulas, and HPS ceilings with noindex headers', function () {
    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('staff');
    $staff->givePermissionTo(['view-inventory', 'manage-inventory']);

    $unitHead = User::factory()->create(['is_active' => true]);
    $unitHead->assignRole('unit-head');

    $proc = createApprovedProcurementWithRab($staff, $unitHead);

    $this->actingAs($staff)
        ->post(route('inventory.procurements.rfq.store', $proc), [
            'vendor_name' => 'PT Mitra Jaringan Nusantara',
            'vendor_email' => 'sales@mitrajaringan.test',
            'expires_days' => 5,
        ])
        ->assertRedirect();

    $invite = InventoryRfqInvite::firstOrFail();
    $plainToken = $invite->token_encrypted;
    expect($plainToken)->toBeString()
        ->and($invite->token_hash)->toBe(InventoryRfqInvite::hashToken($plainToken));

    // Logout to guarantee pure unauthenticated vendor request
    auth()->logout();

    $htmlResponse = $this->get(route('rfq.show', ['token' => $plainToken]));
    $htmlResponse->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Core Switch 48 Port L3')
        ->assertDontSee('24567890')
        ->assertDontSee('88888888')
        ->assertDontSee('markup_pct')
        ->assertDontSee('harga_satuan_modal')
        ->assertDontSee('subtotal_internal');

    $csvResponse = $this->get(route('rfq.csv', ['token' => $plainToken]));
    $csvResponse->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $csvBody = $csvResponse->streamedContent();
    expect($csvBody)->toContain('Core Switch 48 Port L3')
        ->not->toContain('24567890')
        ->not->toContain('88888888')
        ->not->toContain('markup_pct')
        ->not->toContain('harga_satuan_modal');
});

test('vendor quote recalculates server-side, stores PDF privately, blocks honeypot, and awards winner securely', function () {
    Storage::fake('local');

    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('staff');
    $staff->givePermissionTo(['view-inventory', 'manage-inventory']);

    $unitHead = User::factory()->create(['is_active' => true]);
    $unitHead->assignRole('unit-head');

    $proc = createApprovedProcurementWithRab($staff, $unitHead);
    $rfqService = app(ProcurementRfqService::class);
    $issued = $rfqService->createVendorInvite($proc, ['vendor_name' => 'CV Prima Tech'], now()->addDays(3), $staff->id);
    $invite = $issued['invite'];
    $token = $issued['plain_token'];

    // Unknown token returns 404
    $this->get(route('rfq.show', ['token' => str_repeat('x', 40)]))->assertNotFound();

    // Honeypot triggers rejection
    $this->post(route('rfq.submit', ['token' => $token]), [
        'website_hp' => 'https://spam-bot.invalid',
        'unit_prices' => [0 => 22000000],
    ])->assertSessionHasErrors('unit_prices');

    // Valid submission with private PDF upload (server computes 2 * 21500000 = 43000000)
    $pdf = UploadedFile::fake()->create('penawaran-resmi.pdf', 250, 'application/pdf');
    $this->post(route('rfq.submit', ['token' => $token]), [
        'unit_prices' => [0 => 21500000],
        'vendor_notes' => 'Garansi 3 tahun on-site.',
        'quote_pdf' => $pdf,
    ])->assertRedirect();

    $invite->refresh();
    expect($invite->status)->toBe(RfqInviteStatus::Submitted->value)
        ->and((float) $invite->quoted_total)->toBe(43000000.0)
        ->and($invite->attachment_path)->toStartWith("rfq-quotes/{$proc->id}/");

    Storage::disk('local')->assertExists($invite->attachment_path);

    // Authenticated staff can download vendor quote PDF, cross-procurement IDOR returns 404
    $otherProc = InventoryProcurement::create([
        'procurement_code' => InventoryProcurement::generateProcurementCode(),
        'title' => 'Pengadaan Lain',
        'type' => 'new_procurement',
        'status' => ProcurementStatus::Draft->value,
    ]);
    $this->actingAs($staff)
        ->get(route('inventory.procurements.rfq.quote-pdf', [$otherProc, $invite]))
        ->assertNotFound();

    $this->actingAs($staff)
        ->get(route('inventory.procurements.rfq.quote-pdf', [$proc, $invite]))
        ->assertOk();

    // Awarding requires unit-head or super-admin; locks invite afterwards
    $this->actingAs($staff)
        ->patch(route('inventory.procurements.rfq.award', [$proc, $invite]))
        ->assertForbidden();

    $this->actingAs($unitHead)
        ->patch(route('inventory.procurements.rfq.award', [$proc, $invite]))
        ->assertRedirect();

    expect($invite->fresh()->is_winner)->toBeTrue()
        ->and($invite->fresh()->status)->toBe(RfqInviteStatus::Awarded->value);

    // Vendor cannot overwrite quote after award
    $this->post(route('rfq.submit', ['token' => $token]), [
        'unit_prices' => [0 => 1000],
    ])->assertSessionHasErrors('token');
});
