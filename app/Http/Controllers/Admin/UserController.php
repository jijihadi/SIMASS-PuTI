<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Bulk\UserBulkActionGuard;
use App\Domain\Bulk\UserImportPlanner;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkUserActionRequest;
use App\Models\AuditLog;
use App\Models\ServiceCatalog;
use App\Models\Unit;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Services\PublicServiceHealthService;
use App\Support\Csv\CsvTabularReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status', 'all');
        $roleFilter = $request->query('role');

        $query = User::with(['roles', 'unit', 'preferredServices:id,preferred_pic_id,name'])->latest();

        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nim', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($roleFilter) {
            $query->role($roleFilter);
        }

        $users = $query->paginate(10)->withQueryString();

        if ($request->boolean('partial') || $request->header('X-Partial-Fragment') === '1') {
            return view('pages.admin.users.partials.table', compact('users'));
        }

        $roles = Role::pluck('name');
        $units = Unit::orderBy('name')->get();
        $services = ServiceCatalog::orderBy('category')->orderBy('sort_order')->orderBy('name')->get(['id', 'category', 'name', 'preferred_pic_id']);

        return view('pages.admin.users.index', compact('users', 'roles', 'units', 'services', 'status', 'roleFilter', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'username' => strtolower(trim((string) $request->input('username'))),
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'nim' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
            'type' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:100'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'can_be_pic' => ['nullable', 'boolean'],
            'sync_preferred_services' => ['nullable', 'boolean'],
            'preferred_service_ids' => ['nullable', 'array', 'max:200'],
            'preferred_service_ids.*' => ['integer', 'distinct', 'exists:service_catalogs,id'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $randomPassword = $validated['password'] ?? Str::password(12);

        $user = DB::transaction(function () use ($validated, $request, $randomPassword): User {
            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'nim' => $validated['nim'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'type' => $validated['type'] ?? 'Staff',
                'position' => $validated['position'] ?? null,
                'unit_id' => $validated['unit_id'] ?? null,
                'is_active' => true,
                'can_be_pic' => $request->has('can_be_pic') ? $request->boolean('can_be_pic') : true,
                'password' => Hash::make($randomPassword),
            ]);

            $user->assignRole($validated['role']);

            $this->syncPreferredServicesForUser(
                $user,
                $validated['preferred_service_ids'] ?? [],
                $request->boolean('sync_preferred_services') || ! empty($validated['preferred_service_ids']),
            );

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'user.created',
                'model_type' => User::class,
                'model_id' => $user->id,
                'new_values' => ['username' => $user->username, 'role' => $validated['role']],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $user;
        });

        PublicServiceHealthService::forgetCache();

        return back()->with('success', "Pengguna {$user->name} berhasil ditambahkan!");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge([
            'username' => strtolower(trim((string) $request->input('username'))),
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'nim' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
            'type' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:100'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'can_be_pic' => ['nullable', 'boolean'],
            'sync_preferred_services' => ['nullable', 'boolean'],
            'preferred_service_ids' => ['nullable', 'array', 'max:200'],
            'preferred_service_ids.*' => ['integer', 'distinct', 'exists:service_catalogs,id'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $policy = new UserPolicy;
        if ($user->hasRole('super-admin') && $validated['role'] !== 'super-admin') {
            if (! $policy->demote(Auth::user(), $user)) {
                return back()->with('error', 'Tidak dapat mengubah role akun super-admin ini.');
            }
        }

        $userData = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'nim' => $validated['nim'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'type' => $validated['type'] ?? 'Staff',
            'position' => $validated['position'] ?? null,
            'unit_id' => $validated['unit_id'] ?? null,
            'can_be_pic' => $request->has('can_be_pic') ? $request->boolean('can_be_pic') : ($user->can_be_pic ?? true),
        ];

        if (! empty($validated['password'])) {
            $userData['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use ($user, $userData, $validated, $request): void {
            $user->update($userData);
            $user->syncRoles([$validated['role']]);

            $this->syncPreferredServicesForUser(
                $user->fresh(['roles']),
                $validated['preferred_service_ids'] ?? [],
                $request->boolean('sync_preferred_services'),
            );
        });

        PublicServiceHealthService::forgetCache();

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui!");
    }

    /**
     * @param  list<int|string>  $serviceIds
     */
    private function syncPreferredServicesForUser(User $user, array $serviceIds, bool $shouldSync): void
    {
        if (! $user->canBeTicketPic()) {
            ServiceCatalog::where('preferred_pic_id', $user->id)
                ->update(['preferred_pic_id' => null]);

            return;
        }

        if (! $shouldSync) {
            return;
        }

        $selectedIds = array_values(array_unique(array_map('intval', $serviceIds)));

        $clearQuery = ServiceCatalog::where('preferred_pic_id', $user->id);
        if (! empty($selectedIds)) {
            $clearQuery->whereNotIn('id', $selectedIds);
        }
        $clearQuery->update(['preferred_pic_id' => null]);

        if (! empty($selectedIds)) {
            ServiceCatalog::whereIn('id', $selectedIds)
                ->update(['preferred_pic_id' => $user->id]);
        }
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $policy = new UserPolicy;

        if ($request->filled('status')) {
            $targetActive = $request->input('status') === 'active';
            if ($user->is_active === $targetActive) {
                return back();
            }
            if ($user->is_active && ! $targetActive && ! $policy->deactivate(Auth::user(), $user)) {
                return back()->with('error', 'Tindakan deaktivasi ditolak oleh guardrail keamanan.');
            }
            $user->is_active = $targetActive;
        } else {
            if ($user->is_active && ! $policy->deactivate(Auth::user(), $user)) {
                return back()->with('error', 'Tindakan deaktivasi ditolak oleh guardrail keamanan.');
            }
            $user->is_active = ! $user->is_active;
        }

        $clearedPreferredCount = 0;

        DB::transaction(function () use ($user, $request, &$clearedPreferredCount): void {
            $user->save();

            if (! $user->is_active) {
                $clearedPreferredCount = ServiceCatalog::where('preferred_pic_id', $user->id)
                    ->update(['preferred_pic_id' => null]);
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => $user->is_active ? 'user.activated' : 'user.deactivated',
                'model_type' => User::class,
                'model_id' => $user->id,
                'new_values' => [
                    'is_active' => $user->is_active,
                    'cleared_preferred_services' => $clearedPreferredCount,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        if ($clearedPreferredCount > 0) {
            PublicServiceHealthService::forgetCache();
        }

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$user->name} berhasil {$statusText}.");
    }

    public function resetLockout(Request $request, User $user): RedirectResponse
    {
        LoginController::clearLockoutForUser($user);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'user.lockout_reset',
            'model_type' => User::class,
            'model_id' => $user->id,
            'new_values' => ['username' => $user->username],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Kunci percobaan login untuk {$user->name} berhasil direset.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $policy = new UserPolicy;

        if (! $policy->delete(Auth::user(), $user)) {
            return back()->with('error', 'Tindakan penghapusan ditolak oleh guardrail keamanan.');
        }

        $name = $user->name;
        $username = $user->username;
        $user->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'user.deleted',
            'model_type' => User::class,
            'model_id' => $user->id,
            'old_values' => ['username' => $username],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Akun {$name} berhasil dihapus.");
    }

    public function templateCsv(): StreamedResponse
    {
        return CsvTabularReader::streamCsv(
            'template-pengguna-simass-puti.csv',
            ['name', 'username', 'email', 'nim', 'phone', 'type', 'position', 'unit_code', 'role'],
            [
                ['Budi Santoso', 'budisantoso', 'budi@telkomuniversity.ac.id', '1203210001', '081234567890', 'Student Staff', 'Asisten Jaringan', 'PUTI', 'student-staff'],
                ['Siti Rahmawati', 'sitirahma', '', '', '081298765432', 'Staf', 'Teknisi Infrastruktur', 'PUTI', 'staff'],
            ],
        );
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $file = $request->file('csv_file') ?? $request->file('file');
        if (! $file) {
            return back()->with('error', 'Berkas CSV harus diunggah.');
        }

        $parsed = CsvTabularReader::parseFile($file->getRealPath());
        if (empty($parsed['headers']) || ! in_array('username', $parsed['headers'], true) || ! in_array('name', $parsed['headers'], true)) {
            return back()->with('error', 'Header CSV wajib memiliki kolom name dan username.');
        }

        $existingUsernames = array_fill_keys(
            User::whereNotNull('username')->pluck('username')->map(static fn ($u): string => strtolower(trim((string) $u)))->all(),
            true,
        );
        $existingEmails = array_fill_keys(
            User::whereNotNull('email')->pluck('email')->map(static fn ($e): string => strtolower(trim((string) $e)))->all(),
            true,
        );
        $availableRoles = Role::pluck('name')->map(static fn ($r): string => strtolower((string) $r))->all();

        $unitLookup = [];
        foreach (Unit::all(['id', 'code', 'name']) as $unit) {
            if ($unit->code) {
                $unitLookup[strtolower(trim($unit->code))] = $unit->id;
            }
            $unitLookup[strtolower(trim($unit->name))] = $unit->id;
        }

        /** @var User $actor */
        $actor = Auth::user();
        $plan = UserImportPlanner::plan(
            rows: $parsed['rows'],
            existingUsernames: $existingUsernames,
            existingEmails: $existingEmails,
            availableRoles: $availableRoles,
            unitLookup: $unitLookup,
            actorIsSuperAdmin: $actor->hasRole('super-admin'),
        );

        $imported = 0;
        $skipped = $plan['skipped'];
        $blocked = $plan['blocked'];

        DB::transaction(function () use ($plan, $request, &$imported, $skipped, $blocked): void {
            foreach ($plan['valid'] as $row) {
                $user = User::create([
                    'name' => $row['name'],
                    'username' => $row['username'],
                    'email' => $row['email'],
                    'nim' => $row['nim'],
                    'phone' => $row['phone'],
                    'type' => $row['type'],
                    'position' => $row['position'],
                    'unit_id' => $row['unit_id'],
                    'password' => Hash::make(Str::password(16)),
                    'is_active' => true,
                ]);

                $user->assignRole($row['role']);
                $imported++;
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'user.imported',
                'model_type' => User::class,
                'model_id' => null,
                'new_values' => [
                    'imported' => $imported,
                    'skipped' => $skipped,
                    'blocked' => $blocked,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        $blockedNote = $blocked > 0 ? ", {$blocked} diblokir kebijakan role" : '';

        return back()->with('success', "Import CSV selesai: {$imported} akun diimpor, {$skipped} dilewati{$blockedNote}.");
    }

    public function bulkAction(BulkUserActionRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        $action = (string) $request->validated('action');
        $ids = array_values(array_unique(array_map('intval', $request->validated('ids'))));
        $unitId = $request->validated('unit_id') ? (int) $request->validated('unit_id') : null;

        $targets = User::with('roles')->whereIn('id', $ids)->get();
        $totalActiveSuperAdmins = User::role('super-admin')->where('is_active', true)->count();

        $partition = UserBulkActionGuard::partition(
            action: $action,
            actorId: $actor->id,
            actorIsSuperAdmin: $actor->hasRole('super-admin'),
            totalActiveSuperAdmins: $totalActiveSuperAdmins,
            targets: $targets->map(static fn (User $u): array => [
                'id' => $u->id,
                'is_active' => (bool) $u->is_active,
                'is_super_admin' => $u->hasRole('super-admin'),
            ])->all(),
        );

        $allowedIds = $partition['allowed'];
        $blockedCount = count($partition['blocked']);

        if (empty($allowedIds)) {
            return back()->with('error', "Tidak ada akun yang dapat diproses karena diblokir kebijakan keamanan ({$blockedCount} diblokir).");
        }

        $allowedUsers = $targets->whereIn('id', $allowedIds)->values();

        DB::transaction(function () use ($allowedUsers, $allowedIds, $action, $unitId, $blockedCount, $request): void {
            if ($action === 'activate') {
                User::whereIn('id', $allowedIds)->update(['is_active' => true]);
            } elseif ($action === 'deactivate') {
                User::whereIn('id', $allowedIds)->update(['is_active' => false]);
            } elseif ($action === 'assign_unit') {
                User::whereIn('id', $allowedIds)->update(['unit_id' => $unitId]);
            } elseif ($action === 'delete') {
                // Iterate per model so User::softDeleted fires and frees username/email
                foreach ($allowedUsers as $targetUser) {
                    $targetUser->delete();
                }
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => "user.bulk_{$action}",
                'model_type' => User::class,
                'model_id' => null,
                'new_values' => [
                    'ids' => $allowedIds,
                    'action' => $action,
                    'unit_id' => $unitId,
                    'blocked_count' => $blockedCount,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        $verb = match ($action) {
            'activate' => 'diaktifkan',
            'deactivate' => 'dinonaktifkan',
            'assign_unit' => 'dipindahkan unitnya',
            default => 'dihapus',
        };
        $suffix = $blockedCount > 0 ? " ({$blockedCount} diblokir kebijakan keamanan)" : '';

        return back()->with('success', count($allowedIds)." akun pengguna berhasil {$verb}{$suffix}.");
    }
}
