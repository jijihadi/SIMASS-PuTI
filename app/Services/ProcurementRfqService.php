<?php

namespace App\Services;

use App\Enums\NotificationCategory;
use App\Enums\NotificationSeverity;
use App\Enums\ProcurementDocType;
use App\Enums\ProcurementStatus;
use App\Enums\RfqInviteStatus;
use App\Models\AuditLog;
use App\Models\InventoryDocumentTemplate;
use App\Models\InventoryProcurement;
use App\Models\InventoryProcurementDocument;
use App\Models\InventoryRabSnapshot;
use App\Models\InventoryRfqInvite;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ProcurementRfqService
{
    /** @var list<string> */
    private const INTERNAL_ONLY_KEYS = [
        'harga_satuan_modal',
        'markup_pct',
        'harga_satuan_jual',
        'subtotal_internal',
        'dpp_internal',
        'ppn_internal',
        'grand_total_internal',
        'budget_ceiling',
    ];

    public function __construct(
        public RabFormulaEngine $formulaEngine,
        public NotificationService $notifications,
    ) {}

    /**
     * Validate formulas, evaluate dynamic document rows, and persist a new document version.
     *
     * @param  array<string, mixed>  $schema
     * @param  list<array<string, mixed>>  $rows
     * @param  list<array<string, mixed>>  $summaryRules
     * @param  array<string, mixed>  $meta
     */
    public function saveDynamicDocument(
        InventoryProcurement $procurement,
        ProcurementDocType $docType,
        string $title,
        array $schema,
        array $rows,
        array $summaryRules = [],
        ?int $userId = null,
        array $meta = []
    ): InventoryProcurementDocument {
        try {
            $evaluated = $this->formulaEngine->evaluateDocument($schema, $rows, $summaryRules);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'formula' => $e->getMessage(),
            ]);
        }

        $nextVersion = ((int) $procurement->documents()
            ->where('doc_type', $docType->value)
            ->max('version')) + 1;

        return InventoryProcurementDocument::create([
            'procurement_id' => $procurement->id,
            'doc_type' => $docType->value,
            'title' => $title,
            'version' => $nextVersion,
            'schema_json' => $schema,
            'rows_json' => $evaluated['rows'],
            'summary_rules_json' => $summaryRules,
            'computed_totals_json' => $evaluated['computed_totals'],
            'meta_json' => $meta,
            'created_by' => $userId,
        ]);
    }

    /**
     * Freeze an immutable RAB snapshot with strictly segregated internal and vendor-facing public payloads.
     */
    public function freezeRabSnapshot(
        InventoryProcurement $procurement,
        ?InventoryProcurementDocument $rabDoc = null,
        ?int $userId = null
    ): InventoryRabSnapshot {
        $doc = $rabDoc ?? $procurement->documents()->where('doc_type', ProcurementDocType::Rab->value)->latest('id')->first();

        $schema = $doc?->schema_json ?? InventoryDocumentTemplate::defaultRabSchema();
        $summaryRules = $doc?->summary_rules_json ?? ($schema['summary_rules'] ?? []);
        $rows = $doc?->rows_json ?? [];

        try {
            $evaluated = $this->formulaEngine->evaluateDocument($schema, $rows, $summaryRules);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'rab' => $e->getMessage(),
            ]);
        }

        $publicColumns = $this->buildPublicColumns($schema['columns'] ?? []);
        $publicRowKeys = array_values(array_map(static fn (array $col): string => (string) $col['key'], $publicColumns));
        $procurementItems = $procurement->items()->orderBy('id')->get()->values();

        $publicRows = [];
        foreach ($evaluated['rows'] as $idx => $row) {
            $projected = ['row_index' => $idx];
            foreach ($publicRowKeys as $key) {
                if (in_array($key, ['harga_vendor', 'subtotal_vendor'], true)) {
                    continue;
                }
                $projected[$key] = $row[$key] ?? '';
            }

            $matchedItem = $procurementItems->get($idx);
            $rawRefUrl = $matchedItem?->safe_reference_url
                ?? (isset($row['reference_url']) ? trim((string) $row['reference_url']) : null);
            $safeRefUrl = null;
            if ($rawRefUrl !== null && $rawRefUrl !== '') {
                $scheme = strtolower((string) parse_url($rawRefUrl, PHP_URL_SCHEME));
                if (in_array($scheme, ['http', 'https'], true) && filter_var($rawRefUrl, FILTER_VALIDATE_URL) !== false) {
                    $safeRefUrl = $rawRefUrl;
                }
            }

            $refImagePath = $matchedItem?->reference_image_path
                ?? (isset($row['reference_image_path']) && trim((string) $row['reference_image_path']) !== ''
                    ? trim((string) $row['reference_image_path'])
                    : null);

            $projected['reference_url'] = $safeRefUrl;
            $projected['reference_image_path'] = $refImagePath;
            $publicRows[] = $projected;
        }

        $publicSummary = [];
        foreach ($summaryRules as $rule) {
            if (! ($rule['public_visible'] ?? false)) {
                continue;
            }
            $ruleKey = (string) ($rule['key'] ?? '');
            if ($ruleKey !== '' && ! $this->isInternalOnlyKey($ruleKey)) {
                $publicSummary[$ruleKey] = [
                    'label' => (string) ($rule['label'] ?? $ruleKey),
                    'value' => $evaluated['computed_totals'][$ruleKey] ?? 0,
                ];
            }
        }

        $nextVersion = ((int) $procurement->rabSnapshots()->max('version')) + 1;

        return InventoryRabSnapshot::create([
            'procurement_id' => $procurement->id,
            'document_id' => $doc?->id,
            'version' => $nextVersion,
            'internal_payload_json' => [
                'procurement_code' => $procurement->procurement_code,
                'title' => $procurement->title,
                'budget_ceiling' => $procurement->budget_ceiling !== null ? (float) $procurement->budget_ceiling : null,
                'columns' => $schema['columns'] ?? [],
                'rows' => $evaluated['rows'],
                'summary_rules' => $summaryRules,
                'computed_totals' => $evaluated['computed_totals'],
            ],
            'public_payload_json' => [
                'procurement_code' => $procurement->procurement_code,
                'title' => $procurement->title,
                'campus_location' => $procurement->campusLocation?->name,
                'snapshot_version' => $nextVersion,
                'columns' => $publicColumns,
                'rows' => $publicRows,
                'summary' => $publicSummary,
            ],
            'created_by' => $userId,
            'created_at' => now(),
        ]);
    }

    /**
     * Issue a unique tokenized vendor RFQ invitation backed by a frozen RAB snapshot.
     *
     * @param  array{vendor_name: string, vendor_email?: ?string, vendor_phone?: ?string}  $vendorData
     * @return array{invite: InventoryRfqInvite, plain_token: string}
     */
    public function createVendorInvite(
        InventoryProcurement $procurement,
        array $vendorData,
        ?CarbonInterface $expiresAt = null,
        ?int $userId = null
    ): array {
        if ($procurement->statusEnum()?->isTerminal()) {
            throw ValidationException::withMessages([
                'status' => 'Undangan RFQ tidak dapat dibuat untuk pengadaan yang sudah selesai atau dibatalkan.',
            ]);
        }

        return DB::transaction(function () use ($procurement, $vendorData, $expiresAt, $userId): array {
            $snapshot = $procurement->rabSnapshots()->latest('version')->first()
                ?? $this->freezeRabSnapshot($procurement, null, $userId);

            $plainToken = Str::random(64);

            $invite = InventoryRfqInvite::create([
                'procurement_id' => $procurement->id,
                'rab_snapshot_id' => $snapshot->id,
                'vendor_name' => trim($vendorData['vendor_name']),
                'vendor_email' => isset($vendorData['vendor_email']) && trim((string) $vendorData['vendor_email']) !== ''
                    ? strtolower(trim((string) $vendorData['vendor_email']))
                    : null,
                'vendor_phone' => isset($vendorData['vendor_phone']) ? trim((string) $vendorData['vendor_phone']) : null,
                'token_hash' => InventoryRfqInvite::hashToken($plainToken),
                'token_encrypted' => $plainToken,
                'status' => RfqInviteStatus::Pending->value,
                'expires_at' => $expiresAt ?? now()->addDays(7),
                'created_by' => $userId,
            ]);

            if (in_array($procurement->status, [
                ProcurementStatus::Draft->value,
                ProcurementStatus::SpecReview->value,
                ProcurementStatus::Approved->value,
            ], true)) {
                $procurement->update(['status' => ProcurementStatus::RfqOpen->value]);
            }

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'procurement.rfq_invited',
                'model_type' => InventoryRfqInvite::class,
                'model_id' => $invite->id,
                'new_values' => [
                    'procurement_code' => $procurement->procurement_code,
                    'vendor_name' => $invite->vendor_name,
                    'snapshot_version' => $snapshot->version,
                ],
                'created_at' => now(),
            ]);

            return [
                'invite' => $invite,
                'plain_token' => $plainToken,
            ];
        });
    }

    /**
     * Resolve a vendor RFQ invite via constant-length SHA-256 token lookup.
     */
    public function resolvePublicInvite(string $plainToken): ?InventoryRfqInvite
    {
        if (strlen($plainToken) < 32 || strlen($plainToken) > 128) {
            return null;
        }

        $hash = InventoryRfqInvite::hashToken($plainToken);

        return InventoryRfqInvite::with(['rabSnapshot', 'procurement.campusLocation'])
            ->where('token_hash', $hash)
            ->first();
    }

    public function recordVendorView(InventoryRfqInvite $invite): void
    {
        if (! $invite->isOpenForSubmission()) {
            return;
        }

        $updates = [];
        if ($invite->viewed_at === null) {
            $updates['viewed_at'] = now();
        }
        if ($invite->status === RfqInviteStatus::Pending->value) {
            $updates['status'] = RfqInviteStatus::Viewed->value;
        }

        if ($updates !== []) {
            $invite->update($updates);
        }
    }

    /**
     * Authoritatively recalculate and persist a vendor quotation submission from public RAB quantities.
     *
     * @param  array<int|string, numeric|string>  $submittedUnitPrices
     */
    public function submitVendorQuote(
        InventoryRfqInvite $invite,
        array $submittedUnitPrices,
        ?string $vendorNotes = null,
        ?UploadedFile $quotePdf = null
    ): InventoryRfqInvite {
        if (! $invite->isOpenForSubmission() || $invite->procurement?->statusEnum()?->isTerminal()) {
            throw ValidationException::withMessages([
                'token' => 'Tautan RFQ ini sudah kedaluwarsa, dikunci, atau pengadaan telah ditutup.',
            ]);
        }

        $publicPayload = $invite->rabSnapshot?->public_payload_json ?? [];
        $publicRows = $publicPayload['rows'] ?? [];
        if ($publicRows === []) {
            throw ValidationException::withMessages([
                'quotes' => 'Snapshot RAB untuk undangan RFQ ini tidak memiliki daftar item.',
            ]);
        }

        $quotedRows = [];
        $grandTotal = 0.0;

        foreach ($publicRows as $idx => $publicRow) {
            $rowIndex = (int) ($publicRow['row_index'] ?? $idx);
            $rawPrice = $submittedUnitPrices[$rowIndex] ?? $submittedUnitPrices[(string) $rowIndex] ?? null;

            if ($rawPrice === null || $rawPrice === '' || ! is_numeric($rawPrice)) {
                throw ValidationException::withMessages([
                    "unit_prices.{$rowIndex}" => 'Harga satuan wajib diisi berupa angka valid.',
                ]);
            }

            $unitPrice = round((float) $rawPrice, 2);
            if ($unitPrice < 0 || $unitPrice > 99999999999.0) {
                throw ValidationException::withMessages([
                    "unit_prices.{$rowIndex}" => 'Harga satuan berada di luar batas yang wajar.',
                ]);
            }

            $qty = is_numeric($publicRow['qty'] ?? null) ? (float) $publicRow['qty'] : 1.0;
            $subtotal = round($qty * $unitPrice, 0);
            $grandTotal += $subtotal;

            $quotedRows[] = [
                'row_index' => $rowIndex,
                'uraian' => (string) ($publicRow['uraian'] ?? ''),
                'qty' => $qty,
                'satuan' => (string) ($publicRow['satuan'] ?? 'Unit'),
                'harga_vendor' => $unitPrice,
                'subtotal_vendor' => $subtotal,
            ];
        }

        $attachmentPath = $invite->attachment_path;
        if ($quotePdf !== null) {
            $extension = strtolower((string) ($quotePdf->getClientOriginalExtension() ?: $quotePdf->extension()));
            if ($extension !== 'pdf') {
                throw ValidationException::withMessages([
                    'quote_pdf' => 'Lampiran penawaran wajib berupa file PDF valid.',
                ]);
            }

            $filename = (string) Str::uuid().'.pdf';
            $attachmentPath = $quotePdf->storeAs("rfq-quotes/{$invite->procurement_id}", $filename, 'local');
        }

        $saved = DB::transaction(function () use ($invite, $quotedRows, $grandTotal, $vendorNotes, $attachmentPath): InventoryRfqInvite {
            $invite->update([
                'status' => RfqInviteStatus::Submitted->value,
                'submitted_at' => now(),
                'quoted_rows_json' => $quotedRows,
                'quoted_total' => $grandTotal,
                'vendor_notes' => $vendorNotes !== null ? trim($vendorNotes) : null,
                'attachment_path' => $attachmentPath,
            ]);

            return $invite->fresh();
        });

        $this->notifyQuoteReceived($saved);

        return $saved;
    }

    /**
     * Award a winning vendor quotation (closing competing invites and advancing to Executing).
     */
    public function awardWinner(
        InventoryProcurement $procurement,
        InventoryRfqInvite $winnerInvite,
        User $actor
    ): InventoryProcurement {
        if ($winnerInvite->procurement_id !== $procurement->id) {
            throw ValidationException::withMessages([
                'invite_id' => 'Penawaran vendor tidak termasuk dalam proyek pengadaan ini.',
            ]);
        }

        if ($winnerInvite->submitted_at === null || $winnerInvite->quoted_total === null) {
            throw ValidationException::withMessages([
                'invite_id' => 'Hanya vendor yang sudah mengirimkan penawaran yang dapat dipilih sebagai pemenang.',
            ]);
        }

        return DB::transaction(function () use ($procurement, $winnerInvite, $actor): InventoryProcurement {
            $procurement->rfqInvites()
                ->where('id', '!=', $winnerInvite->id)
                ->update([
                    'is_winner' => false,
                    'status' => RfqInviteStatus::Closed->value,
                ]);

            $winnerInvite->update([
                'is_winner' => true,
                'status' => RfqInviteStatus::Awarded->value,
            ]);

            $procurement->update([
                'status' => ProcurementStatus::Executing->value,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'procurement.rfq_awarded',
                'model_type' => InventoryProcurement::class,
                'model_id' => $procurement->id,
                'new_values' => [
                    'procurement_code' => $procurement->procurement_code,
                    'winner_invite_id' => $winnerInvite->id,
                    'vendor_name' => $winnerInvite->vendor_name,
                    'quoted_total' => (float) $winnerInvite->quoted_total,
                ],
                'created_at' => now(),
            ]);

            return $procurement->fresh(['rfqInvites']);
        });
    }

    /**
     * Build side-by-side internal comparison rows across HPS and vendor quotations.
     *
     * @return array<string, mixed>
     */
    public function buildComparisonMatrix(InventoryProcurement $procurement): array
    {
        $snapshot = $procurement->rabSnapshots()->latest('version')->first();
        $internal = $snapshot?->internal_payload_json ?? [];
        $internalRows = $internal['rows'] ?? [];
        $invites = $procurement->rfqInvites()->orderBy('quoted_total')->get();

        $vendorColumns = [];
        foreach ($invites as $invite) {
            $quotedByRow = [];
            foreach ($invite->quoted_rows_json ?? [] as $qRow) {
                $quotedByRow[(int) ($qRow['row_index'] ?? 0)] = $qRow;
            }

            $vendorColumns[] = [
                'invite' => $invite,
                'quoted_by_row' => $quotedByRow,
            ];
        }

        return [
            'snapshot' => $snapshot,
            'internal_rows' => $internalRows,
            'internal_totals' => $internal['computed_totals'] ?? [],
            'vendor_columns' => $vendorColumns,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $columns
     * @return list<array<string, mixed>>
     */
    private function buildPublicColumns(array $columns): array
    {
        $public = [];

        foreach ($columns as $col) {
            $key = (string) ($col['key'] ?? '');
            if ($key === '' || $this->isInternalOnlyKey($key)) {
                continue;
            }

            if (! ($col['public_visible'] ?? false)) {
                continue;
            }

            $type = (string) ($col['type'] ?? 'text');
            $entry = [
                'key' => $key,
                'label' => (string) ($col['label'] ?? $key),
                'type' => $type,
            ];

            if ($type === 'vendor_formula' && isset($col['formula'])) {
                $entry['formula'] = (string) $col['formula'];
            }

            $public[] = $entry;
        }

        return $public;
    }

    private function isInternalOnlyKey(string $key): bool
    {
        $lower = strtolower($key);
        if (in_array($lower, self::INTERNAL_ONLY_KEYS, true)) {
            return true;
        }

        return str_contains($lower, 'modal')
            || str_contains($lower, 'markup')
            || str_contains($lower, 'internal')
            || str_contains($lower, 'hps')
            || str_contains($lower, 'ceiling');
    }

    private function notifyQuoteReceived(InventoryRfqInvite $invite): void
    {
        $procurement = $invite->procurement;
        if (! $procurement) {
            return;
        }

        $recipients = User::role('unit-head')->where('is_active', true)->get();
        if ($procurement->pic) {
            $recipients->push($procurement->pic);
        }

        $formattedTotal = 'Rp '.number_format((float) $invite->quoted_total, 0, ',', '.');

        $this->notifications->sendToUsers(
            users: $recipients,
            category: NotificationCategory::Procurement,
            severity: NotificationSeverity::Info,
            title: "Penawaran Vendor Masuk: {$invite->vendor_name}",
            body: "Vendor {$invite->vendor_name} mengirim penawaran {$formattedTotal} untuk {$procurement->procurement_code}.",
            url: route('inventory.procurements.show', $procurement, false),
            actionLabel: 'Bandingkan Penawaran',
            dedupeKey: "rfq-submitted-{$invite->id}-".optional($invite->submitted_at)->timestamp,
            cooldownHours: 0,
        );
    }
}
