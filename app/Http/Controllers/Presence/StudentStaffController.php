<?php

namespace App\Http\Controllers\Presence;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StudentStaffController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $statusFilter = $request->query('status', 'all');

        $query = User::whereNotNull('position');

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate(7)->withQueryString();

        $staffList = collect($paginator->items())->map(function (User $staff) {
            return [
                'id' => $staff->id,
                'name' => $staff->name,
                'nim' => $staff->nim ?? '-',
                'username' => $staff->username,
                'phone' => $staff->phone ?? '-',
                'email' => $staff->email ?? strtolower(str_replace(' ', '', $staff->name)).'@student.telkomuniversity.ac.id',
                'avatar' => null,
                'role' => $staff->position ?? '-',
                'type' => $staff->type ?? '-',
                'is_active' => (bool) $staff->is_active,
                'spatie_role' => $staff->getRoleNames()->first() ?? '-',
                'face_registered' => ! is_null($staff->face_descriptor),
            ];
        });

        // Statistics
        $totalStudentStaff = User::where('type', 'Student Staff')->count();
        $totalStaff = User::where('type', 'Staf')->count();
        $totalFaceRegistered = User::whereNotNull('face_descriptor')->count();

        $activeStaffCount = User::whereNotNull('position')->where('is_active', true)->count();
        $inactiveStaffCount = User::whereNotNull('position')->where('is_active', false)->count();

        $activeCount = User::whereHas('presences')->count();
        if ($activeCount === 0) {
            $activeCount = User::whereNotNull('position')->where('is_active', true)->count();
        }
        $totalUsers = User::whereNotNull('position')->count();
        $activePercentage = $totalUsers > 0 ? round(($activeStaffCount / $totalUsers) * 100) : 100;

        return view('pages.presence.student-staff', compact(
            'staffList',
            'paginator',
            'totalStudentStaff',
            'totalStaff',
            'totalFaceRegistered',
            'activeCount',
            'activeStaffCount',
            'inactiveStaffCount',
            'activePercentage',
            'search',
            'statusFilter'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'username' => strtolower(trim((string) $request->input('username'))),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'nim' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'type' => ['required', 'string', 'in:Student Staff,Staf'],
            'position' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', Password::defaults()],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $user = User::create([
                'name' => trim($data['name']),
                'username' => $data['username'],
                'email' => $data['email'],
                'nim' => $data['nim'],
                'phone' => $data['phone'],
                'type' => $data['type'],
                'position' => trim($data['position']),
                'is_active' => $request->boolean('is_active', true),
                'password' => Hash::make($data['password'] ?: Str::password(16)),
            ]);

            if ($data['type'] === 'Student Staff') {
                $user->assignRole('student-staff');
            } else {
                $user->assignRole('staff');
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'student_staff.created',
                'model_type' => User::class,
                'model_id' => $user->id,
                'new_values' => [
                    'username' => $user->username,
                    'type' => $user->type,
                    'is_active' => $user->is_active,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Staff baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge([
            'username' => strtolower(trim((string) $request->input('username'))),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username,'.$user->id],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'nim' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'type' => ['required', 'string', 'in:Student Staff,Staf'],
            'position' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', Password::defaults()],
        ]);

        $updateData = [
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'nim' => $data['nim'],
            'phone' => $data['phone'],
            'type' => $data['type'],
            'position' => $data['position'],
            'is_active' => $request->boolean('is_active', true),
        ];

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $oldType = $user->type;
        $updateData['name'] = trim($updateData['name']);
        $updateData['position'] = trim($updateData['position']);

        DB::transaction(function () use ($user, $updateData, $data, $oldType, $request): void {
            $user->update($updateData);

            if ($oldType !== $data['type']) {
                $user->roles()->detach();
                if ($data['type'] === 'Student Staff') {
                    $user->assignRole('student-staff');
                } else {
                    $user->assignRole('staff');
                }
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'student_staff.updated',
                'model_type' => User::class,
                'model_id' => $user->id,
                'old_values' => ['type' => $oldType],
                'new_values' => [
                    'type' => $data['type'],
                    'is_active' => $updateData['is_active'],
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Data staff berhasil diperbarui.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->is_active && Gate::denies('deactivate', $user)) {
            return back()->withErrors(['error' => 'Aksi diblokir oleh kebijakan keamanan akun (tidak dapat menonaktifkan akun sendiri atau super-admin terakhir).']);
        }

        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $label = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Status staff {$user->name} berhasil {$label}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if (Gate::denies('delete', $user)) {
            return back()->withErrors(['error' => 'Aksi diblokir oleh kebijakan keamanan akun (tidak dapat menghapus akun sendiri atau super-admin terakhir).']);
        }

        $user->delete();

        return back()->with('status', 'Staff berhasil dihapus.');
    }
}
