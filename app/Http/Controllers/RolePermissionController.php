<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    /**
     * Display a listing of users and their roles/permissions.
     */
    public function index(Request $request): View
    {
        $query = User::with(['roles', 'permissions'])->orderBy('name');

        if ($request->filled('search')) {
            $term = '%'.trim((string) $request->input('search')).'%';
            $query->where(static function ($q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('username', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        $users = $query->paginate(20)->withQueryString();

        if ($request->boolean('partial') || $request->header('X-Partial-Fragment') === '1') {
            return view('pages.partials.role-permission-table', compact('users'));
        }

        return view('pages.role-permission', compact('users'));
    }

    /**
     * Show the dedicated form for editing a user's role and app-categorized permissions.
     */
    public function edit(User $user): View
    {
        $user->load(['roles', 'permissions']);

        // Main roles: student-staff, staff, unit-head, super-admin
        $mainRoles = [
            'student-staff' => [
                'name' => 'student-staff',
                'label' => 'Student Staff',
                'desc' => 'Asisten mahasiswa untuk operasional harian presensi & tugas teknis.',
                'color' => 'amber',
            ],
            'staff' => [
                'name' => 'staff',
                'label' => 'Staff',
                'desc' => 'Pegawai tetap / tenaga kependidikan dengan akses layanan operasional.',
                'color' => 'emerald',
            ],
            'unit-head' => [
                'name' => 'unit-head',
                'label' => 'Unit Head',
                'desc' => 'Kepala unit untuk persetujuan pengadaan, routing tiket, dan pengawasan operasional.',
                'color' => 'blue',
            ],
            'super-admin' => [
                'name' => 'super-admin',
                'label' => 'Super Admin',
                'desc' => 'Akses penuh tanpa batas ke seluruh modul, pengguna, dan pengaturan sistem.',
                'color' => 'telkom',
            ],
        ];

        // Permissions metadata and application grouping
        $permissionMeta = [
            // Presensi PuTI
            'view-presence' => ['app' => 'Presensi PuTI', 'label' => 'Lihat Data Presensi', 'desc' => 'Melihat daftar kehadiran pegawai'],
            'create-presence' => ['app' => 'Presensi PuTI', 'label' => 'Presensi Mandiri', 'desc' => 'Melakukan check-in dan check-out mandiri'],
            'manage-presence' => ['app' => 'Presensi PuTI', 'label' => 'Kelola Presensi', 'desc' => 'Menyetujui dan mengoreksi data presensi'],
            'view-presence-history' => ['app' => 'Presensi PuTI', 'label' => 'Riwayat Presensi', 'desc' => 'Melihat rekap riwayat kehadiran'],
            'manage-overtime' => ['app' => 'Presensi PuTI', 'label' => 'Kelola Jam Lembur', 'desc' => 'Menyetujui dan mengatur jam lembur'],
            'view-holiday' => ['app' => 'Presensi PuTI', 'label' => 'Lihat Hari Libur', 'desc' => 'Melihat kalender hari libur operasional'],
            'manage-holiday' => ['app' => 'Presensi PuTI', 'label' => 'Kelola Hari Libur', 'desc' => 'Menambah dan mengatur hari libur kalender'],

            // Admin Console
            'access-admin' => ['app' => 'Admin Console', 'label' => 'Akses Admin Console', 'desc' => 'Membuka dan menggunakan konsol admin pusat'],
            'manage-users' => ['app' => 'Admin Console', 'label' => 'Kelola Akun Pengguna', 'desc' => 'Tambah, ubah data, reset password, dan status akun'],
            'manage-modules' => ['app' => 'Admin Console', 'label' => 'Kelola Modul Portal', 'desc' => 'Mengatur modul portal yang aktif dan visibilitasnya'],
            'manage-master-data' => ['app' => 'Admin Console', 'label' => 'Kelola Data Master & SLA', 'desc' => 'Mengatur unit kerja, lokasi kampus, dan target SLA'],
            'view-audit-logs' => ['app' => 'Admin Console', 'label' => 'Lihat Audit Logs', 'desc' => 'Melihat log rekam jejak aktivitas pengguna'],
            'view-roles' => ['app' => 'Admin Console', 'label' => 'Lihat Role & Peran', 'desc' => 'Melihat daftar peran dan hak akses pengguna'],
            'manage-roles' => ['app' => 'Admin Console', 'label' => 'Kelola Role & Peran', 'desc' => 'Mengubah peran dan izin akses pengguna sistem'],
            'view-settings' => ['app' => 'Admin Console', 'label' => 'Lihat Pengaturan Sistem', 'desc' => 'Melihat konfigurasi dan parameter sistem'],
            'manage-settings' => ['app' => 'Admin Console', 'label' => 'Kelola Pengaturan Sistem', 'desc' => 'Mengubah parameter konfigurasi dan sistem'],

            // SIMASS Inventaris
            'view-inventory' => ['app' => 'SIMASS Inventaris', 'label' => 'Lihat Data Inventaris', 'desc' => 'Melihat daftar aset, detail aset, mutasi lokasi, dan riwayat'],
            'create-inventory' => ['app' => 'SIMASS Inventaris', 'label' => 'Tambah & Import Aset', 'desc' => 'Menambahkan data aset baru dan import massal Excel'],
            'manage-inventory' => ['app' => 'SIMASS Inventaris', 'label' => 'Kelola Aset & Mutasi', 'desc' => 'Mengubah, menghapus, mutasi lokasi, serta kelola kategori & data master'],
            'manage-maintenance' => ['app' => 'SIMASS Inventaris', 'label' => 'Kelola Maintenance', 'desc' => 'Menjadwalkan, mencatat, dan menyelesaikan pemeliharaan rutin maupun bulk'],

            // e-Ticket PuTI
            'create-ticket' => ['app' => 'e-Ticket PuTI', 'label' => 'Buat Tiket Internal', 'desc' => 'Membuat tiket gangguan atau permintaan layanan internal dari portal e-Ticket'],
            'manage-ticket' => ['app' => 'e-Ticket PuTI', 'label' => 'Kelola & Tangani Tiket', 'desc' => 'Membuka papan tugas (/ticket/tasks), membalas, mengubah status, menautkan aset, dan membatalkan tiket'],
            'assign-ticket' => ['app' => 'e-Ticket PuTI', 'label' => 'Tugaskan Teknisi Tiket (Atur PIC)', 'desc' => 'Menugaskan, mengalihkan, melepas teknisi PIC, dan melakukan penugasan massal pada tiket'],
            'manage-ticket-routing' => ['app' => 'e-Ticket PuTI', 'label' => 'Atur Routing & Auto-Assign', 'desc' => 'Mengatur preferensi auto-routing layanan dan eligibilitas teknisi di /ticket/routing-preferences'],
        ];

        $allPermissions = Permission::orderBy('name')->get();
        $allPermissionNames = $allPermissions->pluck('name')->values()->all();
        $rolePermissionMap = Role::with('permissions')
            ->whereIn('name', array_keys($mainRoles))
            ->get()
            ->mapWithKeys(static fn (Role $role): array => [
                $role->name => $role->permissions->pluck('name')->values()->all(),
            ])
            ->all();

        $roleDefaultPermissions = [];
        foreach (array_keys($mainRoles) as $roleKey) {
            $roleDefaultPermissions[$roleKey] = $roleKey === 'super-admin'
                ? $allPermissionNames
                : ($rolePermissionMap[$roleKey] ?? []);
        }

        $permissionsByApp = [];

        foreach ($allPermissions as $perm) {
            $name = $perm->name;
            $meta = $permissionMeta[$name] ?? null;

            if ($meta) {
                $appName = $meta['app'];
                $label = $meta['label'];
                $desc = $meta['desc'];
            } elseif (str_contains($name, 'presence') || str_contains($name, 'overtime') || str_contains($name, 'holiday')) {
                $appName = 'Presensi PuTI';
                $label = ucwords(str_replace(['-', '_'], ' ', $name));
                $desc = 'Hak akses modul Presensi PuTI';
            } elseif (str_contains($name, 'ticket') || str_contains($name, 'luna')) {
                $appName = 'e-Ticket PuTI';
                $label = ucwords(str_replace(['-', '_'], ' ', $name));
                $desc = 'Hak akses modul E-Ticketing';
            } elseif (str_contains($name, 'inventory')) {
                $appName = 'SIMASS Inventaris';
                $label = ucwords(str_replace(['-', '_'], ' ', $name));
                $desc = 'Hak akses modul Inventory';
            } else {
                $appName = 'Admin Console';
                $label = ucwords(str_replace(['-', '_'], ' ', $name));
                $desc = 'Hak akses administrasi sistem';
            }

            $permissionsByApp[$appName][] = [
                'name' => $name,
                'label' => $label,
                'desc' => $desc,
            ];
        }

        // All system applications including incoming / coming-soon apps
        $applications = [
            'Presensi PuTI' => [
                'name' => 'Presensi PuTI',
                'slug' => 'presensi-puti',
                'icon' => 'calendar-check',
                'status' => 'active',
                'description' => 'Sistem absensi berbasis AI Face Recognition & Dynamic Geofencing terenkripsi.',
                'permissions' => $permissionsByApp['Presensi PuTI'] ?? [],
            ],
            'Admin Console' => [
                'name' => 'Admin Console',
                'slug' => 'admin-console',
                'icon' => 'shield',
                'status' => 'active',
                'description' => 'Pusat manajemen hak akses, master data, monitoring SLA, dan konfigurasi portal.',
                'permissions' => $permissionsByApp['Admin Console'] ?? [],
            ],
            'e-Ticket PuTI' => [
                'name' => 'e-Ticket PuTI',
                'slug' => 'eticket-puti',
                'icon' => 'ticket',
                'status' => 'active',
                'description' => 'Platform helpdesk, pelaporan insiden, dan permintaan layanan dengan Luna AI.',
                'permissions' => $permissionsByApp['e-Ticket PuTI'] ?? [],
            ],
            'Neing' => [
                'name' => 'Neing',
                'slug' => 'ning-ai',
                'icon' => 'bot',
                'status' => 'coming_soon',
                'description' => 'Agen AI percakapan berbasis Telegram & WhatsApp untuk interaksi layanan instan.',
                'permissions' => [],
            ],
            'WebOsistant' => [
                'name' => 'WebOsistant',
                'slug' => 'webosistant',
                'icon' => 'globe',
                'status' => 'coming_soon',
                'description' => 'CMS generator dan manajemen situs lab/unit kampus berbasis visual modern.',
                'permissions' => [],
            ],
            'SIMASS Inventaris' => [
                'name' => 'SIMASS Inventaris',
                'slug' => 'simass-inventaris',
                'icon' => 'package',
                'status' => 'active',
                'description' => 'Pencatatan aset perangkat keras & lisensi digital, mutasi lokasi, bulk input, dan maintenance terpadu.',
                'permissions' => $permissionsByApp['SIMASS Inventaris'] ?? [],
            ],
        ];

        $userRoles = $user->roles->pluck('name')->toArray();
        $currentRole = $userRoles[0] ?? 'staff';
        $userDirectPermissions = $user->permissions->pluck('name')->toArray();
        $userAllPermissions = $user->getAllPermissions()->pluck('name')->toArray();

        return view('pages.role-permission-edit', compact(
            'user',
            'mainRoles',
            'roleDefaultPermissions',
            'applications',
            'permissionsByApp',
            'currentRole',
            'userDirectPermissions',
            'userAllPermissions'
        ));
    }

    /**
     * Update the user's role and direct permissions.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'user_role' => ['required', 'string', 'in:student-staff,staff,unit-head,super-admin'],
            'user_permissions' => ['nullable', 'array'],
            'user_permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $policy = new UserPolicy;
        if ($user->hasRole('super-admin') && $validated['user_role'] !== 'super-admin') {
            if (! $policy->demote(Auth::user(), $user)) {
                return back()->with('error', 'Tidak dapat mengubah role akun super-admin ini (proteksi akun super-admin terakhir atau akun sendiri).');
            }
        }

        $oldRole = $user->roles->pluck('name')->first();
        $oldPermissions = $user->permissions->pluck('name')->sort()->values()->all();
        $permissions = $validated['user_permissions'] ?? [];

        DB::transaction(function () use ($user, $validated, $permissions, $oldRole, $oldPermissions, $request): void {
            Role::firstOrCreate(['name' => $validated['user_role'], 'guard_name' => 'web']);
            $user->syncRoles([$validated['user_role']]);
            $user->syncPermissions($permissions);

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'user.permissions_updated',
                'model_type' => User::class,
                'model_id' => $user->id,
                'old_values' => [
                    'role' => $oldRole,
                    'permissions' => $oldPermissions,
                ],
                'new_values' => [
                    'role' => $validated['user_role'],
                    'permissions' => collect($permissions)->sort()->values()->all(),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('role-permission')->with('success', "Hak akses pengguna {$user->name} berhasil diperbarui!");
    }
}
