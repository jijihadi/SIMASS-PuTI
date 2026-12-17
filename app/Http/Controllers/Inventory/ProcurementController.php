<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\InventoryAssetType;
use App\Enums\InventoryStatus;
use App\Enums\NotificationCategory;
use App\Enums\NotificationSeverity;
use App\Enums\ProcurementDocType;
use App\Enums\ProcurementStatus;
use App\Enums\ProcurementType;
use App\Enums\RfqInviteStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BulkMaintenanceBatch;
use App\Models\CampusLocation;
use App\Models\InventoryItem;
use App\Models\InventoryProcurement;
use App\Models\InventoryProcurementDocument;
use App\Models\InventoryProcurementItem;
use App\Models\InventoryRfqInvite;
use App\Models\Ticket;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\ProcurementCommissioningService;
use App\Services\ProcurementEscalationService;
use App\Services\ProcurementRfqService;
use App\Services\VendorRabXlsxExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProcurementController extends Controller
{
    public function __construct(
        public ProcurementEscalationService $escalationService,
        public ProcurementRfqService $rfqService,
        public ProcurementCommissioningService $commissioningService,
        public NotificationService $notifications,
        public VendorRabXlsxExporter $xlsxExporter,
    ) {}

    public function index(Request $request): View
    {
        $query = InventoryProcurement::with(['pic', 'campusLocation', 'sourceTicket', 'sourceBulkBatch'])
            ->withCount(['items', 'rfqInvites'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        if ($request->filled('search')) {
            $term = '%'.trim((string) $request->input('search')).'%';
            $query->where(static function ($q) use ($term): void {
                $q->where('procurement_code', 'like', $term)
                    ->orWhere('title', 'like', $term);
            });
        }

        $procurements = $query->paginate(15)->withQueryString();

        $statusCounts = InventoryProcurement::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $types = ProcurementType::cases();
        $statuses = ProcurementStatus::cases();

        if ($request->boolean('partial') || $request->header('X-Partial-Fragment') === '1') {
            return view('pages.inventory.procurements.partials.table', compact('procurements'));
        }

        return view('pages.inventory.procurements.index', compact(
            'procurements',
            'statusCounts',
            'types',
            'statuses',
        ));
    }

    public function create(): View
    {
        $categories = InventoryItem::getCategories();
        $locations = CampusLocation::orderBy('name')->get();
        $eligiblePics = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'position']);
        $replaceableItems = InventoryItem::where('status', '!=', InventoryStatus::Retired->value)
            ->orderBy('asset_code')
            ->get(['id', 'asset_code', 'name', 'category', 'brand_model', 'status']);
        $types = ProcurementType::cases();

        return view('pages.inventory.procurements.create', compact(
            'categories',
            'locations',
            'eligiblePics',
            'replaceableItems',
            'types',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ProcurementType::class)],
            'campus_location_id' => ['nullable', 'exists:campus_locations,id'],
            'pic_user_id' => ['nullable', 'exists:users,id'],
            'budget_ceiling' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],

            // Multi-item input payload (preferred)
            'items' => ['required_without:item_name', 'array', 'min:1', 'max:100'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.category' => ['required', 'string', 'max:100'],
            'items.*.asset_type' => ['required', Rule::enum(InventoryAssetType::class)],
            'items.*.brand_model' => ['nullable', 'string', 'max:255'],
            'items.*.reference_url' => ['nullable', 'url:http,https', 'max:500'],
            'items.*.reference_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:10240'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'items.*.unit_estimate' => ['nullable', 'numeric', 'min:0'],
            'items.*.target_location_id' => ['nullable', 'exists:campus_locations,id'],
            'items.*.source_item_id' => ['nullable', 'exists:inventory_items,id'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],

            // Single-item fallback payload (backwards compatibility)
            'item_name' => ['required_without:items', 'string', 'max:255'],
            'category' => ['required_without:items', 'string', 'max:100'],
            'asset_type' => ['required_without:items', Rule::enum(InventoryAssetType::class)],
            'brand_model' => ['nullable', 'string', 'max:255'],
            'reference_url' => ['nullable', 'url:http,https', 'max:500'],
            'reference_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:10240'],
            'quantity' => ['required_without:items', 'integer', 'min:1', 'max:500'],
            'unit_estimate' => ['nullable', 'numeric', 'min:0'],
            'source_item_id' => ['nullable', 'exists:inventory_items,id'],
        ]);

        $rawItems = [];
        if (! empty($validated['items'])) {
            foreach ($validated['items'] as $idx => $itemInput) {
                $itemInput['_uploaded_image'] = $request->file("items.{$idx}.reference_image");
                $rawItems[] = $itemInput;
            }
        } else {
            $rawItems[] = [
                'item_name' => $validated['item_name'],
                'category' => $validated['category'],
                'asset_type' => $validated['asset_type'],
                'brand_model' => $validated['brand_model'] ?? null,
                'reference_url' => $validated['reference_url'] ?? null,
                '_uploaded_image' => $request->file('reference_image'),
                'quantity' => $validated['quantity'],
                'unit_estimate' => $validated['unit_estimate'] ?? 0,
                'target_location_id' => $validated['campus_location_id'] ?? null,
                'source_item_id' => $validated['source_item_id'] ?? null,
                'notes' => null,
            ];
        }

        $sourceIds = array_values(array_filter(array_map(
            static fn (array $row): int => (int) ($row['source_item_id'] ?? 0),
            $rawItems
        )));
        if (count($sourceIds) !== count(array_unique($sourceIds))) {
            throw ValidationException::withMessages([
                'source_item_id' => 'Aset lama yang sama tidak boleh dipilih lebih dari satu kali dalam satu pengadaan.',
            ]);
        }

        $storedImagePaths = [];
        try {
            $procurement = DB::transaction(function () use ($validated, $rawItems, $sourceIds, $request, &$storedImagePaths): InventoryProcurement {
                if ($sourceIds !== []) {
                    InventoryItem::whereIn('id', $sourceIds)->lockForUpdate()->get();
                    $this->escalationService->assertSourceItemsUnlocked($sourceIds);
                }

                $procurement = InventoryProcurement::create([
                    'procurement_code' => InventoryProcurement::generateProcurementCode(),
                    'title' => trim($validated['title']),
                    'type' => $validated['type'],
                    'status' => ProcurementStatus::Draft->value,
                    'campus_location_id' => $validated['campus_location_id'] ?? null,
                    'pic_user_id' => $validated['pic_user_id'] ?? Auth::id(),
                    'created_by' => Auth::id(),
                    'budget_ceiling' => $validated['budget_ceiling'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($rawItems as $row) {
                    $rowSourceId = ! empty($row['source_item_id']) ? (int) $row['source_item_id'] : null;
                    $actionType = ($validated['type'] === ProcurementType::ReplacementFullChange->value || $rowSourceId !== null)
                        ? 'full_replacement'
                        : 'new_unit';

                    $referenceImagePath = null;
                    if (! empty($row['_uploaded_image'])) {
                        $referenceImagePath = $row['_uploaded_image']->store('procurements/references', 'public');
                        $storedImagePaths[] = $referenceImagePath;
                    }

                    $referenceUrl = isset($row['reference_url']) && trim((string) $row['reference_url']) !== ''
                        ? trim((string) $row['reference_url'])
                        : null;

                    $procurement->items()->create([
                        'action_type' => $actionType,
                        'source_item_id' => $rowSourceId,
                        'category' => $row['category'],
                        'asset_type' => $row['asset_type'],
                        'item_name' => trim($row['item_name']),
                        'brand_model' => $row['brand_model'] ?? null,
                        'reference_url' => $referenceUrl,
                        'reference_image_path' => $referenceImagePath,
                        'quantity' => (int) $row['quantity'],
                        'unit_estimate' => (float) ($row['unit_estimate'] ?? 0),
                        'target_location_id' => $row['target_location_id'] ?? $validated['campus_location_id'] ?? null,
                        'status' => 'planned',
                        'notes' => $row['notes'] ?? null,
                    ]);
                }

                $this->escalationService->seedStarterDocuments($procurement, Auth::id());

                AuditLog::create([
                    'user_id' => Auth::id(),
                    'action' => 'procurement.created',
                    'model_type' => InventoryProcurement::class,
                    'model_id' => $procurement->id,
                    'new_values' => [
                        'procurement_code' => $procurement->procurement_code,
                        'title' => $procurement->title,
                        'type' => $procurement->type,
                        'items_count' => count($rawItems),
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);

                return $procurement;
            });
        } catch (\Throwable $e) {
            foreach ($storedImagePaths as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }

        $itemCount = count($rawItems);

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', "Pengadaan {$procurement->procurement_code} ({$itemCount} item) berhasil dibuat beserta draf Spesifikasi & RAB.");
    }

    public function show(InventoryProcurement $procurement): View
    {
        $procurement->load([
            'pic',
            'creator',
            'approver',
            'campusLocation',
            'sourceTicket',
            'sourceBulkBatch',
            'items.sourceItem',
            'items.targetItem',
            'items.targetLocation',
            'documents.creator',
            'rabSnapshots',
            'rfqInvites',
        ]);

        $comparisonMatrix = $this->rfqService->buildComparisonMatrix($procurement);
        $latestRabDoc = $procurement->latestRabDocument();
        $latestTechDoc = $procurement->documents->where('doc_type', ProcurementDocType::TechSpec->value)->sortByDesc('id')->first();
        $latestSnapshot = $procurement->latestRabSnapshot();

        $categories = InventoryItem::getCategories();
        $locations = CampusLocation::orderBy('name')->get();
        $assetTypes = InventoryAssetType::cases();
        $replaceableItems = InventoryItem::where('status', '!=', InventoryStatus::Retired->value)
            ->orderBy('asset_code')
            ->get(['id', 'asset_code', 'name', 'category', 'brand_model']);

        return view('pages.inventory.procurements.show', compact(
            'procurement',
            'comparisonMatrix',
            'latestRabDoc',
            'latestTechDoc',
            'latestSnapshot',
            'categories',
            'locations',
            'assetTypes',
            'replaceableItems',
        ));
    }

    public function addItem(Request $request, InventoryProcurement $procurement): RedirectResponse
    {
        if ($procurement->statusEnum()?->isTerminal()) {
            return redirect()->route('inventory.procurements.show', $procurement)
                ->with('error', 'Item tidak dapat ditambahkan karena pengadaan sudah selesai atau dibatalkan.');
        }

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'asset_type' => ['required', Rule::enum(InventoryAssetType::class)],
            'brand_model' => ['nullable', 'string', 'max:255'],
            'reference_url' => ['nullable', 'url:http,https', 'max:500'],
            'reference_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:10240'],
            'quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'unit_estimate' => ['nullable', 'numeric', 'min:0'],
            'target_location_id' => ['nullable', 'exists:campus_locations,id'],
            'source_item_id' => ['nullable', 'exists:inventory_items,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $uploadedPath = null;
        try {
            DB::transaction(function () use ($procurement, $validated, $request, &$uploadedPath): void {
                if (! empty($validated['source_item_id'])) {
                    $sourceId = (int) $validated['source_item_id'];
                    InventoryItem::whereKey($sourceId)->lockForUpdate()->first();
                    $this->escalationService->assertSourceItemsUnlocked([$sourceId], $procurement->id);
                }

                if ($request->hasFile('reference_image')) {
                    $uploadedPath = $request->file('reference_image')->store('procurements/references', 'public');
                }

                $referenceUrl = isset($validated['reference_url']) && trim((string) $validated['reference_url']) !== ''
                    ? trim((string) $validated['reference_url'])
                    : null;

                $item = $procurement->items()->create([
                    'action_type' => ! empty($validated['source_item_id']) ? 'full_replacement' : 'new_unit',
                    'source_item_id' => $validated['source_item_id'] ?? null,
                    'category' => $validated['category'],
                    'asset_type' => $validated['asset_type'],
                    'item_name' => trim($validated['item_name']),
                    'brand_model' => $validated['brand_model'] ?? null,
                    'reference_url' => $referenceUrl,
                    'reference_image_path' => $uploadedPath,
                    'quantity' => (int) $validated['quantity'],
                    'unit_estimate' => (float) ($validated['unit_estimate'] ?? 0),
                    'target_location_id' => $validated['target_location_id'] ?? $procurement->campus_location_id,
                    'status' => 'planned',
                    'notes' => $validated['notes'] ?? null,
                ]);

                $this->escalationService->appendItemToDraftDocuments($procurement, $item, Auth::id());
            });
        } catch (\Throwable $e) {
            if ($uploadedPath !== null) {
                Storage::disk('public')->delete($uploadedPath);
            }
            throw $e;
        }

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', 'Item pengadaan berhasil ditambahkan.');
    }

    public function updateItemReference(
        Request $request,
        InventoryProcurement $procurement,
        InventoryProcurementItem $item
    ): RedirectResponse {
        if ((int) $item->procurement_id !== (int) $procurement->id) {
            abort(404);
        }

        if ($procurement->statusEnum()?->isTerminal()) {
            return redirect()->route('inventory.procurements.show', $procurement)
                ->with('error', 'Referensi item tidak dapat diubah karena pengadaan sudah selesai atau dibatalkan.');
        }

        $validated = $request->validate([
            'reference_url' => ['nullable', 'url:http,https', 'max:500'],
            'reference_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:10240'],
            'remove_reference_image' => ['nullable', 'boolean'],
        ]);

        $newImagePath = null;
        $oldImagePath = $item->reference_image_path;

        try {
            DB::transaction(function () use ($request, $validated, $item, &$newImagePath): void {
                $referenceUrl = isset($validated['reference_url']) && trim((string) $validated['reference_url']) !== ''
                    ? trim((string) $validated['reference_url'])
                    : null;

                $finalImagePath = $item->reference_image_path;
                if ($request->boolean('remove_reference_image')) {
                    $finalImagePath = null;
                }
                if ($request->hasFile('reference_image')) {
                    $newImagePath = $request->file('reference_image')->store('procurements/references', 'public');
                    $finalImagePath = $newImagePath;
                }

                $item->update([
                    'reference_url' => $referenceUrl,
                    'reference_image_path' => $finalImagePath,
                ]);
            });
        } catch (\Throwable $e) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }
            throw $e;
        }

        if ($oldImagePath && ($newImagePath !== null || $request->boolean('remove_reference_image'))) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', "Referensi untuk item '{$item->item_name}' berhasil diperbarui.");
    }

    public function submitSpec(InventoryProcurement $procurement): RedirectResponse
    {
        if ($procurement->items()->count() === 0) {
            return redirect()->route('inventory.procurements.show', $procurement)
                ->with('error', 'Tambahkan minimal satu item pengadaan sebelum mengajukan review.');
        }

        $procurement->update(['status' => ProcurementStatus::SpecReview->value]);

        $unitHeads = User::role('unit-head')->where('is_active', true)->get();
        $this->notifications->sendToUsers(
            users: $unitHeads,
            category: NotificationCategory::Procurement,
            severity: NotificationSeverity::Warning,
            title: "Menunggu Persetujuan: {$procurement->procurement_code}",
            body: "Draf Spesifikasi & RAB untuk '{$procurement->title}' diajukan oleh ".(Auth::user()?->name ?? 'Staf').'.',
            url: route('inventory.procurements.show', $procurement, false),
            actionLabel: 'Tinjau & Setujui',
            dedupeKey: "proc-review-{$procurement->id}",
        );

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', 'Spesifikasi & RAB diajukan untuk review Kepala Unit.');
    }

    public function approve(Request $request, InventoryProcurement $procurement): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super-admin', 'unit-head'])) {
            abort(403, 'Hanya Kepala Unit atau Super Admin yang berwenang menyetujui pengadaan.');
        }

        if ($procurement->statusEnum()?->isTerminal()) {
            return redirect()->route('inventory.procurements.show', $procurement)
                ->with('error', 'Pengadaan ini sudah berada pada status akhir.');
        }

        $validated = $request->validate([
            'budget_ceiling' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($procurement, $validated, $user, $request): void {
            $procurement->update([
                'status' => ProcurementStatus::Approved->value,
                'approved_by' => $user->id,
                'approved_at' => now(),
                'budget_ceiling' => $validated['budget_ceiling'] ?? $procurement->budget_ceiling,
            ]);

            if (! $procurement->rabSnapshots()->exists()) {
                $this->rfqService->freezeRabSnapshot($procurement, null, $user->id);
            }

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'procurement.approved',
                'model_type' => InventoryProcurement::class,
                'model_id' => $procurement->id,
                'new_values' => [
                    'procurement_code' => $procurement->procurement_code,
                    'approved_by' => $user->name,
                    'budget_ceiling' => $procurement->budget_ceiling,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        if ($procurement->pic) {
            $this->notifications->sendToUser(
                user: $procurement->pic,
                category: NotificationCategory::Procurement,
                severity: NotificationSeverity::Info,
                title: "Pengadaan Disetujui: {$procurement->procurement_code}",
                body: "Dokumen Spesifikasi & RAB '{$procurement->title}' disetujui oleh {$user->name}. Anda dapat membuka RFQ vendor.",
                url: route('inventory.procurements.show', $procurement, false),
                actionLabel: 'Buat Link RFQ Vendor',
                dedupeKey: "proc-approved-{$procurement->id}",
            );
        }

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', 'Pengadaan disetujui dan snapshot RAB awal siap dibagikan ke vendor.');
    }

    public function saveDocument(Request $request, InventoryProcurement $procurement): RedirectResponse
    {
        if ($procurement->statusEnum()?->isTerminal()) {
            return redirect()->route('inventory.procurements.show', $procurement)
                ->with('error', 'Dokumen tidak dapat diubah pada pengadaan yang sudah selesai atau dibatalkan.');
        }

        $validated = $request->validate([
            'doc_type' => ['required', Rule::enum(ProcurementDocType::class)],
            'title' => ['required', 'string', 'max:255'],
            'schema_json' => ['required', 'string'],
            'rows_json' => ['required', 'string'],
            'summary_rules_json' => ['nullable', 'string'],
        ]);

        $schema = json_decode($validated['schema_json'], true);
        $rows = json_decode($validated['rows_json'], true);
        $summaryRules = ! empty($validated['summary_rules_json'])
            ? json_decode($validated['summary_rules_json'], true)
            : ($schema['summary_rules'] ?? []);

        if (! is_array($schema) || ! is_array($rows) || ! is_array($summaryRules)) {
            return redirect()->route('inventory.procurements.show', $procurement)
                ->withInput()
                ->withErrors(['formula' => 'Format JSON skema atau baris dokumen tidak valid.']);
        }

        $docType = ProcurementDocType::from($validated['doc_type']);
        $doc = $this->rfqService->saveDynamicDocument(
            procurement: $procurement,
            docType: $docType,
            title: trim($validated['title']),
            schema: $schema,
            rows: array_values($rows),
            summaryRules: array_values($summaryRules),
            userId: Auth::id(),
        );

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', "Dokumen '{$doc->title}' versi v{$doc->version} berhasil disimpan dan dihitung ulang.");
    }

    public function freezeSnapshot(InventoryProcurement $procurement): RedirectResponse
    {
        $snapshot = $this->rfqService->freezeRabSnapshot($procurement, null, Auth::id());

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', "Snapshot RAB versi v{$snapshot->version} berhasil dibekukan untuk tautan RFQ vendor.");
    }

    public function createRfqInvite(Request $request, InventoryProcurement $procurement): RedirectResponse
    {
        $validated = $request->validate([
            'vendor_name' => ['required', 'string', 'max:255'],
            'vendor_email' => ['nullable', 'email:filter', 'max:255'],
            'vendor_phone' => ['nullable', 'string', 'max:50'],
            'expires_days' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $expiresAt = Carbon::now()->addDays((int) ($validated['expires_days'] ?? 7));

        $result = $this->rfqService->createVendorInvite(
            procurement: $procurement,
            vendorData: $validated,
            expiresAt: $expiresAt,
            userId: Auth::id(),
        );

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', "Tautan RFQ untuk vendor {$result['invite']->vendor_name} berhasil dibuat.")
            ->with('generated_rfq_url', route('rfq.show', ['token' => $result['plain_token']]));
    }

    public function requestRevision(InventoryProcurement $procurement, InventoryRfqInvite $invite): RedirectResponse
    {
        if ($invite->procurement_id !== $procurement->id) {
            abort(404);
        }

        if ($invite->isWinner || $invite->status === RfqInviteStatus::Awarded->value) {
            return redirect()->route('inventory.procurements.show', $procurement)
                ->with('error', 'Penawaran pemenang yang sudah ditetapkan tidak dapat dikembalikan ke status revisi.');
        }

        $invite->update([
            'status' => RfqInviteStatus::RevisionRequested->value,
            'expires_at' => $invite->isExpired() ? now()->addDays(3) : $invite->expires_at,
        ]);

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', "Status undangan {$invite->vendor_name} dibuka kembali untuk revisi penawaran.");
    }

    public function awardInvite(InventoryProcurement $procurement, InventoryRfqInvite $invite): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super-admin', 'unit-head'])) {
            abort(403, 'Hanya Kepala Unit atau Super Admin yang dapat menetapkan pemenang pengadaan.');
        }

        $this->rfqService->awardWinner($procurement, $invite, $user);

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', "Vendor {$invite->vendor_name} ditetapkan sebagai pemenang. Pengadaan memasuki tahap Eksekusi.");
    }

    public function downloadVendorQuote(InventoryProcurement $procurement, InventoryRfqInvite $invite): BinaryFileResponse
    {
        if ($invite->procurement_id !== $procurement->id || ! $invite->attachment_path) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($invite->attachment_path)) {
            abort(404, 'Berkas penawaran vendor tidak ditemukan.');
        }

        $safeVendor = preg_replace('/[^a-zA-Z0-9_-]/', '_', $invite->vendor_name) ?: 'vendor';

        return response()->download($disk->path($invite->attachment_path), "penawaran_{$safeVendor}.pdf", [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function commission(Request $request, InventoryProcurement $procurement): RedirectResponse
    {
        $validated = $request->validate([
            'deliveries' => ['required', 'array', 'min:1'],
            'deliveries.*.receive_qty' => ['nullable', 'integer', 'min:0', 'max:500'],
            'deliveries.*.serial_numbers' => ['nullable', 'string', 'max:5000'],
            'bast_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        $result = $this->commissioningService->recordDeliveryAndCommission(
            procurement: $procurement,
            deliveries: $validated['deliveries'],
            actor: $actor,
            bastNotes: $validated['bast_notes'] ?? null,
        );

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', "{$result['items_commissioned']} unit baru berhasil diterima, dicatat pada {$result['bast_document']->title}, dan didaftarkan ke Inventaris.");
    }

    public function cancel(Request $request, InventoryProcurement $procurement): RedirectResponse
    {
        if ($procurement->status === ProcurementStatus::Completed->value) {
            return redirect()->route('inventory.procurements.show', $procurement)
                ->with('error', 'Pengadaan yang sudah selesai (completed) tidak dapat dibatalkan.');
        }

        DB::transaction(function () use ($procurement, $request): void {
            $procurement->items()->where('status', '!=', 'commissioned')->update(['status' => 'canceled']);
            $procurement->rfqInvites()->update(['status' => RfqInviteStatus::Closed->value]);
            $procurement->update(['status' => ProcurementStatus::Canceled->value]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'procurement.canceled',
                'model_type' => InventoryProcurement::class,
                'model_id' => $procurement->id,
                'new_values' => ['procurement_code' => $procurement->procurement_code],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', "Pengadaan {$procurement->procurement_code} dibatalkan dan kunci aset terkait dilepaskan.");
    }

    public function escalateTicket(Ticket $ticket): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->can('manage-inventory') && ! $user->can('manage-maintenance'))) {
            abort(403);
        }

        $procurement = $this->escalationService->escalateFromTicket($ticket, $user);

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', "Tiket #{$ticket->ticket_number} berhasil dieskalasi ke pengadaan {$procurement->procurement_code}.");
    }

    public function escalateBulkBatch(BulkMaintenanceBatch $batch): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->can('manage-inventory') && ! $user->can('manage-maintenance'))) {
            abort(403);
        }

        $procurement = $this->escalationService->escalateFromBulkBatch($batch, $user);

        return redirect()->route('inventory.procurements.show', $procurement)
            ->with('success', "Batch {$batch->batch_code} berhasil dieskalasi ke pengadaan {$procurement->procurement_code}.");
    }

    public function printDocument(InventoryProcurement $procurement, InventoryProcurementDocument $document): View
    {
        if ($document->procurement_id !== $procurement->id) {
            abort(404);
        }

        $procurement->load(['campusLocation', 'pic', 'approver', 'sourceTicket', 'sourceBulkBatch', 'items']);

        return view('pages.inventory.procurements.print-document', compact('procurement', 'document'));
    }

    public function exportDocumentXlsx(InventoryProcurement $procurement, InventoryProcurementDocument $document): Response
    {
        if ((int) $document->procurement_id !== (int) $procurement->id) {
            abort(404);
        }

        $procurement->load(['campusLocation', 'pic']);

        $binary = $this->xlsxExporter->buildProcurementDocumentBinary($procurement, $document);
        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $procurement->procurement_code);
        $typeSlug = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $document->doc_type);
        $filename = strtoupper($typeSlug)."_{$code}_v{$document->version}.xlsx";

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportRabXlsx(InventoryProcurement $procurement): Response
    {
        $doc = $procurement->latestRabDocument();
        if (! $doc) {
            abort(404, 'Dokumen RAB belum tersedia untuk pengadaan ini.');
        }

        return $this->exportDocumentXlsx($procurement, $doc);
    }

    public function exportRabCsv(InventoryProcurement $procurement): StreamedResponse
    {
        $snapshot = $procurement->rabSnapshots()->latest('version')->first()
            ?? $this->rfqService->freezeRabSnapshot($procurement, null, Auth::id());

        $payload = $snapshot->internal_payload_json;
        $columns = $payload['columns'] ?? [];
        $rows = $payload['rows'] ?? [];
        $totals = $payload['computed_totals'] ?? [];

        $filename = 'RAB_'.$procurement->procurement_code.'_v'.$snapshot->version.'.csv';

        return response()->streamDownload(function () use ($columns, $rows, $totals): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $headers = array_map(fn (array $c): string => $this->escapeCsvCell((string) ($c['label'] ?? $c['key'] ?? '')), $columns);
            fputcsv($out, $headers);

            foreach ($rows as $row) {
                $line = [];
                foreach ($columns as $col) {
                    $key = (string) ($col['key'] ?? '');
                    $line[] = $this->escapeCsvCell((string) ($row[$key] ?? ''));
                }
                fputcsv($out, $line);
            }

            if ($totals !== []) {
                fputcsv($out, []);
                foreach ($totals as $key => $val) {
                    fputcsv($out, [$this->escapeCsvCell((string) $key), $this->escapeCsvCell((string) $val)]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function escapeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
