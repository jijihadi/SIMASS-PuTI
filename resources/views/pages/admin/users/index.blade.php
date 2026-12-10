@extends('layouts.app-layout')

@section('title', 'Manajemen Pengguna — Admin Console')

@section('content')
    <div class="space-y-6" x-data="{
        createModal: false,
        editModal: false,
        importModal: false,
        selectedIds: [],
        allIds: {{ Js::from($users->pluck('id')->all()) }},
        bulkUnitId: '',
        editUser: { id: null, name: '', username: '', email: '', nim: '', phone: '', type: 'Staff', position: '', unit_id: '', role: 'staff', can_be_pic: true, preferred_service_ids: [] },
        openEdit(user) {
            this.editUser = { ...user, preferred_service_ids: Array.isArray(user.preferred_service_ids) ? user.preferred_service_ids.map(String) : [] };
            this.editModal = true;
            this.$nextTick(() => {
                const applyPreferredServices = () => {
                    if (typeof jQuery !== 'undefined') {
                        const $sel = jQuery('#edit_user_preferred_services');
                        if ($sel.length) {
                            $sel.val(this.editUser.preferred_service_ids).trigger('change');
                        }
                    }
                };
                applyPreferredServices();
                setTimeout(applyPreferredServices, 60);
            });
        }
    }">

        {{-- Top Action Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Manajemen Akun Pengguna</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Kelola data seluruh akun sivitas, staf, teknisi,
                    dan student staff PuTI.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button variant="secondary" size="sm" icon="download" href="{{ route('admin.users.template') }}">
                    Template CSV
                </x-button>
                <x-button type="button" variant="secondary" size="sm" icon="file-up" @click="importModal = true">
                    Impor CSV
                </x-button>
                <x-button type="button" variant="primary" size="sm" icon="user-plus" @click="createModal = true">
                    Tambah Pengguna
                </x-button>
            </div>
        </div>

        {{-- Contextual Bulk Action Bar --}}
        <div x-show="selectedIds.length > 0" x-cloak
            class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-slate-900 text-white dark:bg-gray-800 text-xs">
            <span class="font-semibold">
                <span x-text="selectedIds.length"></span> akun dipilih
            </span>
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.users.bulk-action') }}"
                    data-confirm="Aktifkan semua akun pengguna yang dipilih?">
                    @csrf
                    <input type="hidden" name="action" value="activate">
                    <template x-for="id in selectedIds" :key="'uact-' + id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <button type="submit"
                        class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition-transform duration-150 active:scale-[0.98]">
                        Aktifkan
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.users.bulk-action') }}"
                    data-confirm="Nonaktifkan semua akun pengguna yang dipilih?">
                    @csrf
                    <input type="hidden" name="action" value="deactivate">
                    <template x-for="id in selectedIds" :key="'udeact-' + id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <button type="submit"
                        class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold transition-transform duration-150 active:scale-[0.98]">
                        Nonaktifkan
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.users.bulk-action') }}" class="flex items-center gap-1.5">
                    @csrf
                    <input type="hidden" name="action" value="assign_unit">
                    <template x-for="id in selectedIds" :key="'uunit-' + id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <select name="unit_id" x-model="bulkUnitId" required
                        class="px-2.5 py-1.5 rounded-xl bg-white/10 border border-white/20 text-white text-xs focus:outline-none">
                        <option value="" class="text-gray-900">-- Pilih Unit --</option>
                        @foreach ($units as $u)
                            <option value="{{ $u->id }}" class="text-gray-900">{{ $u->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit"
                        class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold transition-transform duration-150 active:scale-[0.98]">
                        Pindah Unit
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.users.bulk-action') }}"
                    data-confirm="Hapus (soft-delete) semua akun yang dipilih? Username dan email akan dibebaskan.">
                    @csrf
                    <input type="hidden" name="action" value="delete">
                    <template x-for="id in selectedIds" :key="'udel-' + id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <button type="submit"
                        class="px-3 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold transition-transform duration-150 active:scale-[0.98]">
                        Hapus Terpilih
                    </button>
                </form>

                <button type="button" @click="selectedIds = []"
                    class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold">
                    Batal
                </button>
            </div>
        </div>

        {{-- Filter & Search Bar --}}
        <div
            class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 bg-white dark:bg-gray-900 p-4 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="flex items-center gap-1.5 overflow-x-auto text-xs font-semibold">
                <a href="{{ route('admin.users.index', array_merge(request()->query(), ['status' => 'all'])) }}"
                    class="px-3 py-1.5 rounded-lg transition {{ $status === 'all' ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
                    Semua
                </a>
                <a href="{{ route('admin.users.index', array_merge(request()->query(), ['status' => 'active'])) }}"
                    class="px-3 py-1.5 rounded-lg transition {{ $status === 'active' ? 'bg-emerald-600 text-white' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
                    Aktif
                </a>
                <a href="{{ route('admin.users.index', array_merge(request()->query(), ['status' => 'inactive'])) }}"
                    class="px-3 py-1.5 rounded-lg transition {{ $status === 'inactive' ? 'bg-red-600 text-white' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
                    Nonaktif
                </a>
            </div>

            <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, NIM, email..."
                        class="pl-9 pr-3 py-1.5 text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 text-gray-900 dark:text-gray-100 focus:outline-none focus:border-gray-900 dark:focus:border-white w-48 sm:w-64">
                </div>
                <x-button type="submit" variant="secondary" size="sm" icon="search">
                    Filter
                </x-button>
            </form>
        </div>

        {{-- Users Table --}}
        <div
            class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400">
                    <thead
                        class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 font-bold uppercase tracking-wider border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="px-4 py-3.5 w-10">
                                <input type="checkbox" aria-label="Pilih semua pengguna"
                                    :checked="allIds.length > 0 && selectedIds.length === allIds.length"
                                    @change="selectedIds = $event.target.checked ? [...allIds] : []"
                                    class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                            </th>
                            <th class="px-5 py-3.5">Pengguna</th>
                            <th class="px-5 py-3.5">Kontak</th>
                            <th class="px-5 py-3.5">Role</th>
                            <th class="px-5 py-3.5">Unit / Jabatan</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($users as $user)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                <td class="px-4 py-3.5">
                                    <input type="checkbox" value="{{ $user->id }}" x-model.number="selectedIds"
                                        aria-label="Pilih pengguna {{ $user->name }}"
                                        class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-9 h-9 rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold flex items-center justify-center shrink-0 text-xs">
                                            {{ strtoupper(substr($user->name, 0, 2)) }}
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-900 dark:text-white text-sm">{{ $user->name }}
                                            </p>
                                            <p class="text-[11px] text-gray-400">@<span>{{ $user->username }}</span>
                                                {{ $user->nim ? '· NIM: ' . $user->nim : '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="text-gray-700 dark:text-gray-300">{{ $user->email ?? '-' }}</p>
                                    <p class="text-[11px] text-gray-400">{{ $user->phone ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @php
                                        $roleName = $user->roles->first()?->name ?? 'user';
                                    @endphp
                                    <span
                                        class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-md text-[11px] font-semibold
                                    {{ $roleName === 'super-admin'
                                        ? 'bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300 border border-purple-200 dark:border-purple-800'
                                        : ($roleName === 'unit-head' || $roleName === 'unit_head'
                                            ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800'
                                            : ($roleName === 'staff'
                                                ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800'
                                                : ($roleName === 'student-staff'
                                                    ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800'
                                                    : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 border border-gray-200 dark:border-gray-700'))) }}">
                                        {{ $roleName }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="text-gray-700 dark:text-gray-300 font-medium">
                                        {{ $user->unit?->name ?? ($user->type ?? '-') }}</p>
                                    <p class="text-[11px] text-gray-400">
                                        {{ $user->position ?? '-' }}
                                        @if (! ($user->can_be_pic ?? true))
                                            <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 font-semibold">Non-PIC</span>
                                        @endif
                                    </p>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" class="inline-block">
                                        @csrf
                                        @method('PATCH')
                                        <div class="inline-flex items-center p-0.5 rounded-full bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-2xs"
                                            title="Ubah status akun (Aktif / Nonaktif)">
                                            <button type="submit" name="status" value="active"
                                                class="flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold transition {{ $user->is_active ? 'bg-emerald-500 text-white shadow-xs cursor-default' : 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer' }}"
                                                {{ $user->is_active ? 'disabled' : '' }}>
                                                <span class="w-1.5 h-1.5 rounded-full {{ $user->is_active ? 'bg-white' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                                Aktif
                                            </button>
                                            <button type="submit" name="status" value="inactive"
                                                class="flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold transition {{ ! $user->is_active ? 'bg-rose-500 text-white shadow-xs cursor-default' : 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer' }}"
                                                {{ ! $user->is_active ? 'disabled' : '' }}>
                                                <span class="w-1.5 h-1.5 rounded-full {{ ! $user->is_active ? 'bg-white' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                                Nonaktif
                                            </button>
                                        </div>
                                    </form>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        @php
                                            $isLockedOut = \App\Http\Controllers\Auth\LoginController::isUserLockedOut($user);
                                            $hasFailedAttempts = $isLockedOut || \App\Http\Controllers\Auth\LoginController::hasFailedAttempts($user);
                                        @endphp
                                        @if ($hasFailedAttempts)
                                            <form method="POST" action="{{ route('admin.users.reset-lockout', $user) }}" class="inline">
                                                @csrf
                                                @if ($isLockedOut)
                                                    <x-button type="submit" variant="table-amber" icon="unlock"
                                                        class="!bg-amber-500 !text-white hover:!bg-amber-600 ring-2 ring-amber-300/60 dark:ring-amber-700/60 whitespace-nowrap"
                                                        title="Akun sedang terkunci — klik untuk buka kunci login">
                                                        Buka Kunci
                                                    </x-button>
                                                @else
                                                    <x-button type="submit" variant="table" icon="rotate-ccw"
                                                        class="whitespace-nowrap"
                                                        title="Terdapat percobaan login gagal — klik untuk reset">
                                                        Reset Lock
                                                    </x-button>
                                                @endif
                                            </form>
                                        @else
                                            <x-button type="button" variant="table" icon="rotate-ccw" disabled
                                                class="!opacity-40 !cursor-not-allowed whitespace-nowrap"
                                                title="Tidak ada percobaan login gagal">
                                                Reset Lock
                                            </x-button>
                                        @endif

                                        <x-button variant="table" icon="edit-3"
                                            @click="openEdit({{ Js::from([
                                                'id' => $user->id,
                                                'name' => $user->name,
                                                'username' => $user->username,
                                                'email' => $user->email ?? '',
                                                'nim' => $user->nim ?? '',
                                                'phone' => $user->phone ?? '',
                                                'type' => $user->type ?? 'Staff',
                                                'position' => $user->position ?? '',
                                                'unit_id' => $user->unit_id ?? '',
                                                'role' => $user->roles->first()?->name ?? 'staff',
                                                'can_be_pic' => (bool) ($user->can_be_pic ?? true),
                                                'preferred_service_ids' => $user->preferredServices->pluck('id')->all(),
                                            ]) }})" title="Edit Pengguna">
                                            Edit
                                        </x-button>

                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                            data-confirm="Anda akan menghapus pengguna {{ $user->name }}, aksi ini tidak bisa dibatalkan?"
                                            class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="table-danger" icon="trash-2" title="Hapus Pengguna">
                                                Hapus
                                            </x-button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-gray-400">
                                    <i data-lucide="users" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
                                    <p>Tidak ada pengguna yang sesuai kriteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        {{-- Create User Modal --}}
        <div x-show="createModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
            style="display: none;">
            <div @click.away="createModal = false"
                class="bg-white dark:bg-gray-900 rounded-2xl max-w-lg w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="font-bold text-gray-900 dark:text-white text-base">Tambah Pengguna Baru</h3>
                    <button @click="createModal = false" class="text-gray-400 hover:text-gray-600"><i data-lucide="x"
                            class="w-5 h-5"></i></button>
                </div>
                <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4 mt-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Lengkap
                                *</label>
                            <input type="text" name="name" required
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Username
                                *</label>
                            <input type="text" name="username" required
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Email</label>
                            <input type="email" name="email"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">NIM /
                                NIP</label>
                            <input type="text" name="nim"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Role *</label>
                            <select name="role" required
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                                @foreach ($roles as $r)
                                    <option value="{{ $r }}">{{ $r }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Unit</label>
                            <select name="unit_id"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                                <option value="">-- Tanpa Unit --</option>
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Posisi /
                                Jabatan</label>
                            <input type="text" name="position" placeholder="e.g. IT Support"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kata Sandi
                                (Opsional)</label>
                            <input type="password" name="password" placeholder="Dibuat otomatis jika kosong"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="hidden" name="can_be_pic" value="0">
                        <input type="checkbox" name="can_be_pic" id="create_user_can_be_pic" value="1" checked
                            class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                        <label for="create_user_can_be_pic" class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Boleh menjadi PIC Tiket (hilangkan centang jika hanya boleh jadi anggota tim)
                        </label>
                    </div>

                    <div class="pt-1">
                        <input type="hidden" name="sync_preferred_services" value="1">
                        <label for="create_user_preferred_services"
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            PIC Layanan Prioritas (Multi-Select, Opsional)
                        </label>
                        <select name="preferred_service_ids[]" id="create_user_preferred_services" multiple
                            placeholder="Pilih layanan yang diprioritaskan untuk pegawai ini..."
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                            @foreach ($services as $svc)
                                <option value="{{ $svc->id }}">{{ $svc->name }} ({{ $svc->category }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                        <button type="button" @click="createModal = false"
                            class="px-4 py-2 text-xs font-semibold text-gray-600 rounded-xl hover:bg-gray-100">Batal</button>
                        <button type="submit"
                            class="px-4 py-2 text-xs font-semibold bg-gray-900 text-white dark:bg-white dark:text-gray-900 rounded-xl hover:bg-black">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit User Modal --}}
        <div x-show="editModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
            style="display: none;">
            <div @click.away="editModal = false"
                class="bg-white dark:bg-gray-900 rounded-2xl max-w-lg w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="font-bold text-gray-900 dark:text-white text-base">Ubah Data Pengguna</h3>
                    <button @click="editModal = false" class="text-gray-400 hover:text-gray-600"><i data-lucide="x"
                            class="w-5 h-5"></i></button>
                </div>
                <form method="POST" :action="`{{ url('admin/users') }}/${editUser.id}`" class="space-y-4 mt-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Lengkap
                                *</label>
                            <input type="text" name="name" x-model="editUser.name" required
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Username
                                *</label>
                            <input type="text" name="username" x-model="editUser.username" required
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Email</label>
                            <input type="email" name="email" x-model="editUser.email"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">NIM /
                                NIP</label>
                            <input type="text" name="nim" x-model="editUser.nim"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Role *</label>
                            <select name="role" x-model="editUser.role" required
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                                @foreach ($roles as $r)
                                    <option value="{{ $r }}">{{ $r }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Unit</label>
                            <select name="unit_id" x-model="editUser.unit_id"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                                <option value="">-- Tanpa Unit --</option>
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Posisi /
                                Jabatan</label>
                            <input type="text" name="position" x-model="editUser.position"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Reset Sandi
                                (Opsional)</label>
                            <input type="password" name="password" placeholder="Biarkan kosong jika tidak diubah"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="hidden" name="can_be_pic" value="0">
                        <input type="checkbox" name="can_be_pic" id="edit_user_can_be_pic" value="1" x-model="editUser.can_be_pic"
                            class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                        <label for="edit_user_can_be_pic" class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Boleh menjadi PIC Tiket (hilangkan centang jika hanya boleh jadi anggota tim)
                        </label>
                    </div>

                    <div class="pt-1">
                        <input type="hidden" name="sync_preferred_services" value="1">
                        <label for="edit_user_preferred_services"
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            PIC Layanan Prioritas (Multi-Select)
                        </label>
                        <select name="preferred_service_ids[]" id="edit_user_preferred_services" multiple
                            :disabled="!editUser.can_be_pic"
                            placeholder="Pilih layanan yang diprioritaskan untuk pegawai ini..."
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                            @foreach ($services as $svc)
                                <option value="{{ $svc->id }}">{{ $svc->name }} ({{ $svc->category }})</option>
                            @endforeach
                        </select>
                        <p x-show="!editUser.can_be_pic" x-cloak class="text-[11px] text-gray-400 mt-1">
                            Non-PIC tidak dapat menjadi PIC prioritas layanan; layanan sebelumnya akan direset saat disimpan.
                        </p>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                        <button type="button" @click="editModal = false"
                            class="px-4 py-2 text-xs font-semibold text-gray-600 rounded-xl hover:bg-gray-100">Batal</button>
                        <button type="submit"
                            class="px-4 py-2 text-xs font-semibold bg-gray-900 text-white dark:bg-white dark:text-gray-900 rounded-xl hover:bg-black">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Import CSV Modal --}}
        <div x-show="importModal" x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div @click.away="importModal = false"
                x-show="importModal"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-[0.97]"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-[0.97]"
                class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="font-bold text-gray-900 dark:text-white text-base">Impor Pengguna via CSV</h3>
                    <button type="button" @click="importModal = false" class="text-gray-400 hover:text-gray-600"><i data-lucide="x"
                            class="w-5 h-5"></i></button>
                </div>
                <form method="POST" action="{{ route('admin.users.import-csv') }}" enctype="multipart/form-data"
                    class="space-y-4 mt-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Pilih Berkas
                            CSV</label>
                        <input type="file" name="csv_file" accept=".csv,text/csv" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5">
                        <p class="text-[11px] text-gray-400 mt-1">Kolom wajib: <code>name</code>, <code>username</code>.
                            Opsional: <code>email</code>, <code>nim</code>, <code>phone</code>, <code>type</code>, <code>position</code>, <code>unit_code</code>, <code>role</code>.
                        </p>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-gray-100 dark:border-gray-800">
                        <a href="{{ route('admin.users.template') }}" class="text-xs text-telkom-600 dark:text-telkom-400 font-semibold hover:underline">
                            Unduh Template CSV
                        </a>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="importModal = false"
                                class="px-4 py-2 text-xs font-semibold text-gray-600 rounded-xl hover:bg-gray-100">Batal</button>
                            <button type="submit"
                                class="px-4 py-2 text-xs font-semibold bg-gray-900 text-white dark:bg-white dark:text-gray-900 rounded-xl hover:bg-black transition-transform duration-150 active:scale-[0.98]">Unggah
                                & Impor</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
