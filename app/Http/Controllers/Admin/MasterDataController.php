<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Bulk\MasterDataDeleteGuard;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CampusLocation;
use App\Models\InventoryCategory;
use App\Models\InventoryConditionLookup;
use App\Models\InventoryItem;
use App\Models\InventoryStatusLookup;
use App\Models\InventoryType;
use App\Models\ServiceCatalog;
use App\Models\Unit;
use App\Models\User;
use App\Services\PublicServiceHealthService;
use App\Services\TicketAssignmentService;
use App\Support\Csv\CsvTabularReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterDataController extends Controller
{
    public function index(): View
    {
        $units = Unit::withCount('users')->orderBy('name')->get();
        $locations = CampusLocation::with(['parent', 'children'])->orderBy('type')->orderBy('name')->get();
        $services = ServiceCatalog::with(['defaultUnit', 'preferredPic'])->ordered()->get();
        $picCandidates = app(TicketAssignmentService::class)->eligibleTechnicians(picOnly: true)->sortBy('name')->values();
        $inventoryCategories = InventoryCategory::withCount('items')->orderBy('id')->get();
        $inventoryTypes = InventoryType::withCount('items')->orderBy('id')->get();
        $inventoryStatuses = InventoryStatusLookup::withCount('items')->orderBy('id')->get();
        $inventoryConditions = InventoryConditionLookup::withCount('items')->orderBy('id')->get();

        return view('pages.admin.master-data.index', compact(
            'units',
            'locations',
            'services',
            'picCandidates',
            'inventoryCategories',
            'inventoryTypes',
            'inventoryStatuses',
            'inventoryConditions'
        ));
    }

    // Units
    public function storeUnit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:units,code'],
        ]);

        $unit = Unit::create($validated);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'unit.created',
            'model_type' => Unit::class,
            'model_id' => $unit->id,
            'new_values' => $validated,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.master-data.index', ['tab' => 'units'])->with('success', "Unit {$unit->name} berhasil ditambahkan!");
    }

    public function updateUnit(Request $request, Unit $unit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('units', 'code')->ignore($unit->id)],
        ]);

        $unit->update($validated);

        return redirect()->route('admin.master-data.index', ['tab' => 'units'])->with('success', "Unit {$unit->name} berhasil diperbarui!");
    }

    public function destroyUnit(Unit $unit): RedirectResponse
    {
        $name = $unit->name;
        $unit->delete();

        return redirect()->route('admin.master-data.index', ['tab' => 'units'])->with('success', "Unit {$name} berhasil dihapus.");
    }

    // Locations
    public function storeLocation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'exists:campus_locations,id'],
            'type' => ['required', 'in:building,floor,room'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
        ]);

        $loc = CampusLocation::create($validated);

        return redirect()->route('admin.master-data.index', ['tab' => 'locations'])->with('success', "Lokasi {$loc->name} ({$loc->type}) berhasil ditambahkan!");
    }

    public function updateLocation(Request $request, CampusLocation $location): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'exists:campus_locations,id'],
            'type' => ['required', 'in:building,floor,room'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
        ]);

        $location->update($validated);

        return redirect()->route('admin.master-data.index', ['tab' => 'locations'])->with('success', "Lokasi {$location->name} berhasil diperbarui!");
    }

    public function destroyLocation(CampusLocation $location): RedirectResponse
    {
        $name = $location->name;
        $location->delete();

        return redirect()->route('admin.master-data.index', ['tab' => 'locations'])->with('success', "Lokasi {$name} berhasil dihapus.");
    }

    // Service Catalog & SLA
    public function storeService(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9-]+$/'],
            'authority' => ['nullable', 'in:local,central'],
            'default_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'preferred_pic_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'default_team_size' => ['nullable', 'integer', 'min:1', 'max:5'],
            'sla_resolution_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        if (! empty($validated['preferred_pic_id'])) {
            $preferredPic = User::find((int) $validated['preferred_pic_id']);
            if (! $preferredPic || ! $preferredPic->canBeTicketPic()) {
                throw ValidationException::withMessages([
                    'preferred_pic_id' => 'PIC prioritas harus merupakan staf/student staff aktif yang diizinkan menjadi PIC.',
                ]);
            }
        }

        $validated['category'] = trim($validated['category']);
        $validated['name'] = trim($validated['name']);
        $validated['authority'] = $validated['authority'] ?? 'local';
        $validated['default_unit_id'] = ! empty($validated['default_unit_id']) ? (int) $validated['default_unit_id'] : null;
        $validated['preferred_pic_id'] = ! empty($validated['preferred_pic_id']) ? (int) $validated['preferred_pic_id'] : null;
        $validated['default_team_size'] = (int) ($validated['default_team_size'] ?? 1);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        $service = ServiceCatalog::create($validated);
        PublicServiceHealthService::forgetCache();

        return redirect()->route('admin.master-data.index', ['tab' => 'services'])->with('success', "Layanan {$service->name} (SLA {$service->sla_resolution_hours} jam) berhasil disimpan!");
    }

    public function updateService(Request $request, ServiceCatalog $service): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9-]+$/'],
            'authority' => ['nullable', 'in:local,central'],
            'default_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'preferred_pic_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'default_team_size' => ['nullable', 'integer', 'min:1', 'max:5'],
            'sla_resolution_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['preferred_pic_id'])) {
            $preferredPic = User::find((int) $validated['preferred_pic_id']);
            if (! $preferredPic || ! $preferredPic->canBeTicketPic()) {
                throw ValidationException::withMessages([
                    'preferred_pic_id' => 'PIC prioritas harus merupakan staf/student staff aktif yang diizinkan menjadi PIC.',
                ]);
            }
        }

        $validated['category'] = trim($validated['category']);
        $validated['name'] = trim($validated['name']);
        $validated['authority'] = $validated['authority'] ?? ($service->authority ?: 'local');
        $validated['default_unit_id'] = ! empty($validated['default_unit_id']) ? (int) $validated['default_unit_id'] : null;
        $validated['preferred_pic_id'] = ! empty($validated['preferred_pic_id']) ? (int) $validated['preferred_pic_id'] : null;
        $validated['default_team_size'] = (int) ($validated['default_team_size'] ?? $service->default_team_size ?? 1);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? $service->sort_order ?? 0);
        $validated['is_active'] = $request->boolean('is_active');

        $service->update($validated);
        PublicServiceHealthService::forgetCache();

        return redirect()->route('admin.master-data.index', ['tab' => 'services'])->with('success', "Layanan {$service->name} berhasil diperbarui!");
    }

    public function destroyService(ServiceCatalog $service): RedirectResponse
    {
        $name = $service->name;
        $service->delete();
        PublicServiceHealthService::forgetCache();

        return redirect()->route('admin.master-data.index', ['tab' => 'services'])->with('success', "Layanan {$name} berhasil dihapus.");
    }

    public function templateServices(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-katalog-layanan-puti.csv"',
        ];

        $columns = [
            'category',
            'name',
            'sla_resolution_hours',
            'authority',
            'icon',
            'description',
            'is_active',
            'sort_order',
            'default_unit_code',
            'preferred_pic_username',
            'default_team_size',
        ];
        $sampleRows = [
            ['Jaringan & Internet', 'Wi-Fi Kampus (Eduroam / TelU-Guest)', 4, 'local', 'wifi', 'Kendala koneksi Wi-Fi kampus dan login Eduroam di area gedung.', 1, 10, 'NET', '', 1],
            ['Akun & Akses Terpadu', 'Akun iGracias & Single Sign-On (SSO)', 8, 'central', 'key-round', 'Pendampingan login SSO dan sinkronisasi akun iGracias.', 1, 20, '', '', 1],
        ];

        return response()->stream(function () use ($columns, $sampleRows): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $columns);
            foreach ($sampleRows as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        }, 200, $headers);
    }

    public function importServicesCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $file = $request->file('file');
        $handle = $file ? fopen($file->getRealPath(), 'r') : false;

        if ($handle === false) {
            return redirect()->route('admin.master-data.index', ['tab' => 'services'])
                ->with('error', 'Gagal membaca berkas CSV katalog layanan.');
        }

        $header = fgetcsv($handle);
        if (! is_array($header) || empty($header)) {
            fclose($handle);

            return redirect()->route('admin.master-data.index', ['tab' => 'services'])
                ->with('error', 'Berkas CSV kosong atau tidak memiliki header.');
        }

        // Strip UTF-8 BOM from first header cell if present
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]) ?? (string) $header[0];
        $header = array_map(static fn ($col): string => strtolower(trim((string) $col)), $header);

        if (! in_array('category', $header, true) || ! in_array('name', $header, true)) {
            fclose($handle);

            return redirect()->route('admin.master-data.index', ['tab' => 'services'])
                ->with('error', 'Header CSV wajib memiliki kolom category dan name.');
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        $unitLookup = [];
        foreach (Unit::get(['id', 'code', 'name']) as $unit) {
            if ($unit->code) {
                $unitLookup[mb_strtolower(trim($unit->code))] = $unit->id;
            }
            $unitLookup[mb_strtolower(trim($unit->name))] = $unit->id;
        }

        $picLookup = [];
        foreach (User::where('is_active', true)->where('can_be_pic', true)->get() as $candidateUser) {
            if ($candidateUser->username && $candidateUser->canBeTicketPic()) {
                $picLookup[mb_strtolower(trim($candidateUser->username))] = $candidateUser->id;
            }
        }

        DB::transaction(function () use ($handle, $header, $request, $unitLookup, $picLookup, &$created, &$updated, &$skipped): void {
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) === 1 && trim((string) $row[0]) === '') {
                    continue;
                }

                $padded = array_pad(array_slice($row, 0, count($header)), count($header), '');
                $data = array_combine($header, array_map(static fn ($val): string => trim((string) $val), $padded));

                $category = $data['category'] ?? '';
                $name = $data['name'] ?? '';
                $slaRaw = $data['sla_resolution_hours'] ?? '24';
                $authorityRaw = strtolower($data['authority'] ?? 'local');
                $iconRaw = strtolower($data['icon'] ?? '');
                $description = ($data['description'] ?? '') !== '' ? mb_substr($data['description'], 0, 1000) : null;
                $sortOrderRaw = $data['sort_order'] ?? '0';
                $isActiveRaw = strtolower($data['is_active'] ?? '1');
                $unitRef = mb_strtolower($data['default_unit_code'] ?? '');
                $picRef = mb_strtolower($data['preferred_pic_username'] ?? '');
                $teamSizeRaw = $data['default_team_size'] ?? '';

                if ($category === '' || mb_strlen($category) > 100 || $name === '' || mb_strlen($name) > 255) {
                    $skipped++;

                    continue;
                }

                if (! is_numeric($slaRaw) || (int) $slaRaw < 1 || (int) $slaRaw > 720) {
                    $skipped++;

                    continue;
                }

                if ($authorityRaw !== '' && ! in_array($authorityRaw, ['local', 'central'], true)) {
                    $skipped++;

                    continue;
                }

                $authority = $authorityRaw !== '' ? $authorityRaw : 'local';
                $icon = ($iconRaw !== '' && preg_match('/^[a-z0-9-]+$/', $iconRaw) === 1 && strlen($iconRaw) <= 50)
                    ? $iconRaw
                    : null;
                $sortOrder = is_numeric($sortOrderRaw) ? max(0, min(9999, (int) $sortOrderRaw)) : 0;
                $isActive = ! in_array($isActiveRaw, ['0', 'false', 'no', 'nonaktif'], true);

                $existing = ServiceCatalog::query()
                    ->whereRaw('LOWER(category) = ?', [mb_strtolower($category)])
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->first();

                $defaultUnitId = $unitRef !== ''
                    ? ($unitLookup[$unitRef] ?? $existing?->default_unit_id)
                    : ($existing?->default_unit_id);

                $preferredPicId = $picRef !== ''
                    ? ($picLookup[$picRef] ?? $existing?->preferred_pic_id)
                    : ($existing?->preferred_pic_id);

                $defaultTeamSize = is_numeric($teamSizeRaw)
                    ? max(1, min(5, (int) $teamSizeRaw))
                    : ($existing?->default_team_size ?? 1);

                $payload = [
                    'category' => $category,
                    'name' => $name,
                    'sla_resolution_hours' => (int) $slaRaw,
                    'authority' => $authority,
                    'default_unit_id' => $defaultUnitId,
                    'preferred_pic_id' => $preferredPicId,
                    'default_team_size' => $defaultTeamSize,
                    'icon' => $icon ?? $existing?->icon,
                    'description' => $description ?? $existing?->description,
                    'is_active' => $isActive,
                    'sort_order' => $sortOrder,
                ];

                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    ServiceCatalog::create($payload);
                    $created++;
                }
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'service_catalog.imported',
                'model_type' => ServiceCatalog::class,
                'model_id' => null,
                'new_values' => [
                    'created' => $created,
                    'updated' => $updated,
                    'skipped' => $skipped,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        fclose($handle);
        PublicServiceHealthService::forgetCache();

        return redirect()->route('admin.master-data.index', ['tab' => 'services'])
            ->with('success', "Import CSV layanan selesai: {$created} baru, {$updated} diperbarui, {$skipped} dilewati.");
    }

    public function bulkUpdateServiceStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:service_catalogs,id'],
            'is_active' => ['required', 'boolean'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $isActive = (bool) $validated['is_active'];

        DB::transaction(function () use ($ids, $isActive, $request): void {
            ServiceCatalog::query()
                ->whereIn('id', $ids)
                ->update(['is_active' => $isActive]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'service_catalog.bulk_status_updated',
                'model_type' => ServiceCatalog::class,
                'model_id' => null,
                'new_values' => [
                    'ids' => $ids,
                    'is_active' => $isActive,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        PublicServiceHealthService::forgetCache();

        $label = $isActive ? 'diaktifkan' : 'dinonaktifkan';
        $count = count($ids);

        return redirect()->route('admin.master-data.index', ['tab' => 'services'])
            ->with('success', "{$count} layanan berhasil {$label}.");
    }

    // Inventory Categories
    public function storeInventoryCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:inventory_categories,name'],
            'code' => ['nullable', 'string', 'max:50', 'unique:inventory_categories,code'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $cat = InventoryCategory::create($validated);

        return $this->redirectWithTab('inventory-categories', "Kategori inventaris {$cat->name} berhasil ditambahkan!");
    }

    public function updateInventoryCategory(Request $request, InventoryCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('inventory_categories', 'name')->ignore($category->id)],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('inventory_categories', 'code')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $oldName = $category->name;
        $category->update($validated);

        // Cascade rename to items
        if ($oldName !== $category->name) {
            InventoryItem::where('category', $oldName)->update(['category' => $category->name]);
        }

        return $this->redirectWithTab('inventory-categories', "Kategori {$category->name} berhasil diperbarui!");
    }

    public function destroyInventoryCategory(InventoryCategory $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        return $this->redirectWithTab('inventory-categories', "Kategori inventaris {$name} berhasil dihapus.");
    }

    // Inventory Types
    public function storeInventoryType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', 'unique:inventory_types,code'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $type = InventoryType::create($validated);

        return $this->redirectWithTab('inventory-types', "Tipe inventaris {$type->name} berhasil ditambahkan!");
    }

    public function updateInventoryType(Request $request, InventoryType $type): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', Rule::unique('inventory_types', 'code')->ignore($type->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $oldCode = $type->code;
        $type->update($validated);

        if ($oldCode !== $type->code) {
            InventoryItem::where('asset_type', $oldCode)->update(['asset_type' => $type->code]);
        }

        return $this->redirectWithTab('inventory-types', "Tipe inventaris {$type->name} berhasil diperbarui!");
    }

    public function destroyInventoryType(InventoryType $type): RedirectResponse
    {
        $name = $type->name;
        $type->delete();

        return $this->redirectWithTab('inventory-types', "Tipe inventaris {$name} berhasil dihapus.");
    }

    // Inventory Statuses
    public function storeInventoryStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', 'unique:inventory_statuses,code'],
            'color' => ['required', 'string', 'max:30'],
        ]);

        $status = InventoryStatusLookup::create($validated);

        return $this->redirectWithTab('inventory-statuses', "Status {$status->name} berhasil ditambahkan!");
    }

    public function updateInventoryStatus(Request $request, InventoryStatusLookup $status): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', Rule::unique('inventory_statuses', 'code')->ignore($status->id)],
            'color' => ['required', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $oldCode = $status->code;
        $status->update($validated);

        if ($oldCode !== $status->code) {
            InventoryItem::where('status', $oldCode)->update(['status' => $status->code]);
        }

        return $this->redirectWithTab('inventory-statuses', "Status {$status->name} berhasil diperbarui!");
    }

    public function destroyInventoryStatus(InventoryStatusLookup $status): RedirectResponse
    {
        $name = $status->name;
        $status->delete();

        return $this->redirectWithTab('inventory-statuses', "Status {$name} berhasil dihapus.");
    }

    // Inventory Conditions
    public function storeInventoryCondition(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', 'unique:inventory_conditions,code'],
            'color' => ['required', 'string', 'max:30'],
        ]);

        $condition = InventoryConditionLookup::create($validated);

        return $this->redirectWithTab('inventory-conditions', "Kondisi {$condition->name} berhasil ditambahkan!");
    }

    public function updateInventoryCondition(Request $request, InventoryConditionLookup $condition): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', Rule::unique('inventory_conditions', 'code')->ignore($condition->id)],
            'color' => ['required', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $oldCode = $condition->code;
        $condition->update($validated);

        if ($oldCode !== $condition->code) {
            InventoryItem::where('condition', $oldCode)->update(['condition' => $condition->code]);
        }

        return $this->redirectWithTab('inventory-conditions', "Kondisi {$condition->name} berhasil diperbarui!");
    }

    public function destroyInventoryCondition(InventoryConditionLookup $condition): RedirectResponse
    {
        $name = $condition->name;
        $condition->delete();

        return $this->redirectWithTab('inventory-conditions', "Kondisi {$name} berhasil dihapus.");
    }

    // ---------------------------------------------------------
    // Unified Bulk Handling (Template CSV, Import CSV Upsert, Bulk Status & Delete)
    // ---------------------------------------------------------

    public function templateMasterData(string $resource): StreamedResponse
    {
        if ($resource === 'services') {
            return $this->templateServices();
        }

        $definitions = [
            'units' => [
                'filename' => 'template-unit-kerja-puti.csv',
                'columns' => ['name', 'code'],
                'samples' => [
                    ['Direktorat Pusat Teknologi Informasi', 'PUTI'],
                    ['Bagian Akademik & Kemahasiswaan', 'BAAK'],
                ],
            ],
            'locations' => [
                'filename' => 'template-lokasi-kampus-puti.csv',
                'columns' => ['type', 'name', 'code', 'parent_code'],
                'samples' => [
                    ['building', 'Gedung A', 'GD-A', ''],
                    ['floor', 'Lantai 2 Gedung A', 'GD-A-L2', 'GD-A'],
                    ['room', 'Lab Komputer 201', 'LAB-201', 'GD-A-L2'],
                ],
            ],
            'inventory-categories' => [
                'filename' => 'template-kategori-inventaris-puti.csv',
                'columns' => ['name', 'code', 'description', 'is_active'],
                'samples' => [
                    ['Perangkat Jaringan', 'NET', 'Switch, Access Point, Router, dan perangkat jaringan kampus.', 1],
                    ['Komputer & PC Lab', 'PC', 'Komputer praktikum laboratorium dan PC kerja staf.', 1],
                ],
            ],
            'inventory-types' => [
                'filename' => 'template-tipe-aset-puti.csv',
                'columns' => ['name', 'code', 'description', 'is_active'],
                'samples' => [
                    ['Aset Fisik', 'physical', 'Perangkat keras fisik di lingkungan kampus.', 1],
                    ['Aset Digital / Lisensi', 'digital', 'Lisensi software, domain, dan sertifikat SSL.', 1],
                ],
            ],
            'inventory-statuses' => [
                'filename' => 'template-status-aset-puti.csv',
                'columns' => ['name', 'code', 'color', 'is_active'],
                'samples' => [
                    ['Aktif', 'active', 'emerald', 1],
                    ['Dalam Pemeliharaan', 'maintenance', 'amber', 1],
                ],
            ],
            'inventory-conditions' => [
                'filename' => 'template-kondisi-aset-puti.csv',
                'columns' => ['name', 'code', 'color', 'is_active'],
                'samples' => [
                    ['Baik', 'good', 'emerald', 1],
                    ['Rusak', 'damaged', 'red', 1],
                ],
            ],
        ];

        abort_unless(isset($definitions[$resource]), 404);
        $def = $definitions[$resource];

        return response()->stream(function () use ($def): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $def['columns']);
            foreach ($def['samples'] as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$def['filename'].'"',
        ]);
    }

    public function importMasterDataCsv(Request $request, string $resource): RedirectResponse
    {
        if ($resource === 'services') {
            return $this->importServicesCsv($request);
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $file = $request->file('file');
        $parsed = $file ? CsvTabularReader::parseFile($file->getRealPath()) : ['headers' => [], 'rows' => [], 'truncated' => false];

        if (empty($parsed['headers'])) {
            return $this->redirectWithTab($resource, 'Berkas CSV kosong atau tidak memiliki header.', 'error');
        }

        $rows = $parsed['rows'];

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $allowedColors = ['emerald', 'blue', 'amber', 'red', 'purple', 'gray', 'slate', 'indigo', 'rose', 'orange'];

        $modelClass = match ($resource) {
            'units' => Unit::class,
            'locations' => CampusLocation::class,
            'inventory-categories' => InventoryCategory::class,
            'inventory-types' => InventoryType::class,
            'inventory-statuses' => InventoryStatusLookup::class,
            'inventory-conditions' => InventoryConditionLookup::class,
            default => abort(404),
        };

        DB::transaction(function () use ($resource, $rows, $allowedColors, $modelClass, $request, &$created, &$updated, &$skipped): void {
            // For locations, sort building -> floor -> room so parent rows exist before children
            if ($resource === 'locations') {
                $orderMap = ['building' => 1, 'floor' => 2, 'room' => 3];
                usort($rows, static fn (array $a, array $b): int => ($orderMap[strtolower($a['type'] ?? '')] ?? 9) <=> ($orderMap[strtolower($b['type'] ?? '')] ?? 9));
            }

            foreach ($rows as $data) {
                $isActive = ! in_array(strtolower($data['is_active'] ?? '1'), ['0', 'false', 'no', 'nonaktif'], true);

                if ($resource === 'units') {
                    $name = $data['name'] ?? '';
                    $code = ($data['code'] ?? '') !== '' ? mb_substr($data['code'], 0, 50) : null;
                    if ($name === '' || mb_strlen($name) > 255) {
                        $skipped++;

                        continue;
                    }

                    $existing = $code !== null
                        ? Unit::whereRaw('LOWER(code) = ?', [mb_strtolower($code)])->first()
                        : Unit::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

                    if ($existing) {
                        $existing->update(['name' => $name, 'code' => $code ?? $existing->code]);
                        $updated++;
                    } else {
                        Unit::create(['name' => $name, 'code' => $code]);
                        $created++;
                    }
                } elseif ($resource === 'locations') {
                    $type = strtolower($data['type'] ?? '');
                    $name = $data['name'] ?? '';
                    $code = ($data['code'] ?? '') !== '' ? mb_substr($data['code'], 0, 50) : null;
                    $parentRef = $data['parent_code'] ?? ($data['parent_name'] ?? '');

                    if (! in_array($type, ['building', 'floor', 'room'], true) || $name === '' || mb_strlen($name) > 255) {
                        $skipped++;

                        continue;
                    }

                    $parentId = null;
                    if ($parentRef !== '') {
                        $parent = CampusLocation::whereRaw('LOWER(code) = ?', [mb_strtolower($parentRef)])
                            ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($parentRef)])
                            ->first();
                        $parentId = $parent?->id;
                    }

                    $existing = $code !== null
                        ? CampusLocation::whereRaw('LOWER(code) = ?', [mb_strtolower($code)])->first()
                        : CampusLocation::where('type', $type)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

                    if ($existing) {
                        $existing->update([
                            'type' => $type,
                            'name' => $name,
                            'code' => $code ?? $existing->code,
                            'parent_id' => $parentId ?? $existing->parent_id,
                        ]);
                        $updated++;
                    } else {
                        CampusLocation::create([
                            'type' => $type,
                            'name' => $name,
                            'code' => $code,
                            'parent_id' => $parentId,
                        ]);
                        $created++;
                    }
                } elseif ($resource === 'inventory-categories') {
                    $name = $data['name'] ?? '';
                    $code = ($data['code'] ?? '') !== '' ? mb_substr($data['code'], 0, 50) : null;
                    $description = ($data['description'] ?? '') !== '' ? mb_substr($data['description'], 0, 500) : null;

                    if ($name === '' || mb_strlen($name) > 100) {
                        $skipped++;

                        continue;
                    }

                    $existing = InventoryCategory::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                        ->when($code !== null, static fn ($q) => $q->orWhereRaw('LOWER(code) = ?', [mb_strtolower($code)]))
                        ->first();

                    if ($existing) {
                        $oldName = $existing->name;
                        $existing->update([
                            'name' => $name,
                            'code' => $code ?? $existing->code,
                            'description' => $description ?? $existing->description,
                            'is_active' => $isActive,
                        ]);
                        if ($oldName !== $name) {
                            InventoryItem::where('category', $oldName)->update(['category' => $name]);
                        }
                        $updated++;
                    } else {
                        InventoryCategory::create([
                            'name' => $name,
                            'code' => $code,
                            'description' => $description,
                            'is_active' => $isActive,
                        ]);
                        $created++;
                    }
                } elseif ($resource === 'inventory-types') {
                    $name = $data['name'] ?? '';
                    $code = strtolower($data['code'] ?? '');
                    $description = ($data['description'] ?? '') !== '' ? mb_substr($data['description'], 0, 500) : null;

                    if ($name === '' || mb_strlen($name) > 100 || $code === '' || strlen($code) > 30) {
                        $skipped++;

                        continue;
                    }

                    $existing = InventoryType::whereRaw('LOWER(code) = ?', [$code])->first();
                    if ($existing) {
                        $existing->update([
                            'name' => $name,
                            'description' => $description ?? $existing->description,
                            'is_active' => $isActive,
                        ]);
                        $updated++;
                    } else {
                        InventoryType::create([
                            'name' => $name,
                            'code' => $code,
                            'description' => $description,
                            'is_active' => $isActive,
                        ]);
                        $created++;
                    }
                } elseif ($resource === 'inventory-statuses' || $resource === 'inventory-conditions') {
                    $name = $data['name'] ?? '';
                    $code = strtolower($data['code'] ?? '');
                    $colorRaw = strtolower($data['color'] ?? 'gray');
                    $color = in_array($colorRaw, $allowedColors, true) ? $colorRaw : 'gray';

                    if ($name === '' || mb_strlen($name) > 100 || $code === '' || strlen($code) > 30) {
                        $skipped++;

                        continue;
                    }

                    /** @var InventoryStatusLookup|InventoryConditionLookup|null $existing */
                    $existing = $modelClass::whereRaw('LOWER(code) = ?', [$code])->first();
                    if ($existing) {
                        $existing->update([
                            'name' => $name,
                            'color' => $color,
                            'is_active' => $isActive,
                        ]);
                        $updated++;
                    } else {
                        $modelClass::create([
                            'name' => $name,
                            'code' => $code,
                            'color' => $color,
                            'is_active' => $isActive,
                        ]);
                        $created++;
                    }
                }
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => "master_data.{$resource}.imported",
                'model_type' => $modelClass,
                'model_id' => null,
                'new_values' => [
                    'created' => $created,
                    'updated' => $updated,
                    'skipped' => $skipped,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return $this->redirectWithTab(
            $resource,
            "Import CSV selesai: {$created} baru, {$updated} diperbarui, {$skipped} dilewati."
        );
    }

    public function bulkMasterDataAction(Request $request, string $resource): RedirectResponse
    {
        $config = [
            'units' => ['model' => Unit::class, 'table' => 'units', 'has_active' => false, 'label' => 'unit kerja'],
            'locations' => ['model' => CampusLocation::class, 'table' => 'campus_locations', 'has_active' => false, 'label' => 'lokasi kampus'],
            'services' => ['model' => ServiceCatalog::class, 'table' => 'service_catalogs', 'has_active' => true, 'label' => 'layanan'],
            'inventory-categories' => ['model' => InventoryCategory::class, 'table' => 'inventory_categories', 'has_active' => true, 'label' => 'kategori inventaris'],
            'inventory-types' => ['model' => InventoryType::class, 'table' => 'inventory_types', 'has_active' => true, 'label' => 'tipe aset'],
            'inventory-statuses' => ['model' => InventoryStatusLookup::class, 'table' => 'inventory_statuses', 'has_active' => true, 'label' => 'status aset'],
            'inventory-conditions' => ['model' => InventoryConditionLookup::class, 'table' => 'inventory_conditions', 'has_active' => true, 'label' => 'kondisi aset'],
        ];

        abort_unless(isset($config[$resource]), 404);
        $meta = $config[$resource];

        $allowedActions = $meta['has_active']
            ? ['activate', 'deactivate', 'delete']
            : ['delete'];

        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in($allowedActions)],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', Rule::exists($meta['table'], 'id')],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $action = (string) $validated['action'];
        $modelClass = $meta['model'];
        $blockedCount = 0;

        if ($action === 'delete') {
            $recordsForGuard = $this->loadRecordsForDeleteGuard($resource, $ids);
            $partition = MasterDataDeleteGuard::partition($resource, $recordsForGuard);
            $ids = $partition['deletable'];
            $blockedCount = count($partition['blocked']);

            if (empty($ids)) {
                return $this->redirectWithTab(
                    $resource,
                    "Tidak ada {$meta['label']} yang dapat dihapus karena masih digunakan atau merupakan kode bawaan sistem ({$blockedCount} diblokir).",
                    'error'
                );
            }
        }

        DB::transaction(function () use ($modelClass, $ids, $action, $resource, $request, $blockedCount): void {
            if ($action === 'activate' || $action === 'deactivate') {
                $modelClass::query()
                    ->whereIn('id', $ids)
                    ->update(['is_active' => $action === 'activate']);
            } else {
                $modelClass::query()
                    ->whereIn('id', $ids)
                    ->delete();
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => "master_data.{$resource}.bulk_{$action}",
                'model_type' => $modelClass,
                'model_id' => null,
                'new_values' => [
                    'ids' => $ids,
                    'action' => $action,
                    'blocked_count' => $blockedCount,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        if ($resource === 'services') {
            PublicServiceHealthService::forgetCache();
        }

        $count = count($ids);
        $verb = match ($action) {
            'activate' => 'diaktifkan',
            'deactivate' => 'dinonaktifkan',
            default => 'dihapus',
        };
        $suffix = $blockedCount > 0 ? " ({$blockedCount} diblokir karena masih digunakan atau kode bawaan sistem)" : '';

        return $this->redirectWithTab($resource, "{$count} {$meta['label']} berhasil {$verb}{$suffix}.");
    }

    /**
     * @param  list<int>  $ids
     * @return list<array{id: int, code?: ?string, name?: ?string, in_use_count?: int, children_count?: int}>
     */
    private function loadRecordsForDeleteGuard(string $resource, array $ids): array
    {
        return match ($resource) {
            'units' => Unit::withCount('users')->whereIn('id', $ids)->get()
                ->map(static fn (Unit $u): array => ['id' => $u->id, 'code' => $u->code, 'name' => $u->name, 'in_use_count' => (int) $u->users_count])
                ->all(),
            'locations' => CampusLocation::withCount('children')->whereIn('id', $ids)->get()
                ->map(static function (CampusLocation $loc): array {
                    $assetRefs = InventoryItem::where('building_id', $loc->id)
                        ->orWhere('floor_id', $loc->id)
                        ->orWhere('campus_location_id', $loc->id)
                        ->count();

                    return [
                        'id' => $loc->id,
                        'code' => $loc->code,
                        'name' => $loc->name,
                        'in_use_count' => $assetRefs,
                        'children_count' => (int) $loc->children_count,
                    ];
                })
                ->all(),
            'inventory-categories' => InventoryCategory::withCount('items')->whereIn('id', $ids)->get()
                ->map(static fn (InventoryCategory $c): array => ['id' => $c->id, 'code' => $c->code, 'name' => $c->name, 'in_use_count' => (int) $c->items_count])
                ->all(),
            'inventory-types' => InventoryType::withCount('items')->whereIn('id', $ids)->get()
                ->map(static fn (InventoryType $t): array => ['id' => $t->id, 'code' => $t->code, 'name' => $t->name, 'in_use_count' => (int) $t->items_count])
                ->all(),
            'inventory-statuses' => InventoryStatusLookup::withCount('items')->whereIn('id', $ids)->get()
                ->map(static fn (InventoryStatusLookup $s): array => ['id' => $s->id, 'code' => $s->code, 'name' => $s->name, 'in_use_count' => (int) $s->items_count])
                ->all(),
            'inventory-conditions' => InventoryConditionLookup::withCount('items')->whereIn('id', $ids)->get()
                ->map(static fn (InventoryConditionLookup $c): array => ['id' => $c->id, 'code' => $c->code, 'name' => $c->name, 'in_use_count' => (int) $c->items_count])
                ->all(),
            default => array_map(static fn (int $id): array => ['id' => $id, 'in_use_count' => 0], $ids),
        };
    }

    private function redirectWithTab(string $tab, string $message, string $flashKey = 'success'): RedirectResponse
    {
        $route = str_contains(url()->previous(), 'inventory/master-data')
            ? 'inventory.master-data'
            : 'admin.master-data.index';

        return redirect()->route($route, ['tab' => $tab])->with($flashKey, $message);
    }
}
