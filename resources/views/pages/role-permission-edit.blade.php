@extends('layouts.app-layout')

@section('title', 'Pengaturan Peran & Hak Akses — ' . $user->name)

@section('content')
    <div class="space-y-6 max-w-5xl mx-auto pb-28">
        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Pengaturan Peran & Hak Akses</h1>
            </div>
            <x-button variant="secondary" size="sm" icon="arrow-left" href="{{ route('role-permission') }}" class="shrink-0">
                Kembali ke Daftar Akses
            </x-button>
        </div>

        @if (session('error'))
            <div
                class="p-4 bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 text-xs font-semibold rounded-2xl border border-red-200 dark:border-red-900/60 flex items-center gap-2">
                <iconify-icon icon="lucide:alert-circle" class="text-base shrink-0" aria-hidden="true"></iconify-icon>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- User Summary Card --}}
        <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <div
                        class="w-12 h-12 rounded-full gradient-telkom text-white flex items-center justify-center font-bold text-lg aspect-square shadow-xs shrink-0">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-gray-900 dark:text-white truncate">
                            {{ $user->name }}
                            <small class="text-gray-500">
                                @if ($user->username)
                                    {{ '@' . $user->username }}
                                @endif
                            </small>
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                            {{ $user->email ?? 'Tidak ada email' }}

                            @if ($user->nim)
                                <span class="mx-1">•</span>NIM/NIP: <span
                                    class="font-mono text-gray-700 dark:text-gray-300">{{ $user->nim }}</span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 self-start sm:self-auto sm:ml-auto">
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400 border border-emerald-200/60 dark:border-emerald-800' : 'bg-gray-100 text-gray-600 border border-gray-200' }}">
                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-telkom-50 text-telkom-700 dark:bg-telkom-950/50 dark:text-telkom-400 border border-telkom-200/60 dark:border-telkom-900 capitalize">
                        {{ str_replace('-', ' ', $currentRole) }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Main Form --}}
        <form id="rolePermissionForm" method="POST" action="{{ route('role-permission.update', $user) }}"
            class="space-y-6">
            @csrf

            {{-- Section 1: Main Role Selection --}}
            <div
                class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="font-bold text-base text-gray-900 dark:text-white flex items-center gap-2">
                        <iconify-icon icon="lucide:badge-check" class="text-xl text-telkom-600" aria-hidden="true"></iconify-icon>
                        Pilih Peran Utama (Role)
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Pilih satu peran utama yang mendasari wewenang dasar akun pengguna ini.
                    </p>
                </div>

                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($mainRoles as $rKey => $role)
                        @php
                            $isSelected = $currentRole === $rKey;
                        @endphp
                        <label data-role-card="{{ $rKey }}"
                            class="relative flex items-start gap-3.5 p-4 rounded-2xl border-2 cursor-pointer transition-all hover:border-telkom-400 dark:hover:border-telkom-600 group {{ $isSelected ? 'border-telkom-600 bg-telkom-50/20 dark:bg-telkom-950/20' : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900' }}">
                            <input type="radio" name="user_role" value="{{ $rKey }}"
                                {{ $isSelected ? 'checked' : '' }} required
                                class="mt-0.5 w-4 h-4 text-telkom-600 border-gray-300 focus:ring-telkom-500 cursor-pointer shrink-0">
                            <div class="space-y-1">
                                <span
                                    class="font-bold text-sm text-gray-900 dark:text-white block group-hover:text-telkom-600 dark:group-hover:text-telkom-400 transition-colors">
                                    {{ $role['label'] }}
                                </span>
                                <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                                    {{ $role['desc'] }}
                                </p>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Section 2: App-Categorized Permissions --}}
            <div
                class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div
                    class="p-6 border-b border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="font-bold text-base text-gray-900 dark:text-white flex items-center gap-2">
                            <iconify-icon icon="lucide:layers" class="text-xl text-telkom-600" aria-hidden="true"></iconify-icon>
                            Hak Akses Modul Berdasarkan Aplikasi
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            Atur izin spesifik per modul aplikasi untuk pengguna ini secara terstruktur.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-button type="button" variant="secondary" size="md" icon="check-square" onclick="toggleAllGlobal(true)"
                            class="border border-gray-200 dark:border-gray-700">
                            Centang Semua
                        </x-button>
                        <x-button type="button" variant="secondary" size="md" icon="square" onclick="toggleAllGlobal(false)"
                            class="border border-gray-200 dark:border-gray-700">
                            Kosongkan Semua
                        </x-button>
                    </div>
                </div>

                <div class="p-6 space-y-8">
                    @foreach ($applications as $appKey => $app)
                        @php
                            $perms = $app['permissions'] ?? [];
                            $isComingSoon = ($app['status'] ?? 'active') === 'coming_soon';
                        @endphp
                        <div class="space-y-3" id="group-{{ $app['slug'] }}">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 bg-gray-50 dark:bg-gray-800/50 px-4 py-2.5 rounded-2xl border border-gray-100 dark:border-gray-800">
                                <div class="flex items-center gap-2.5">
                                    <div
                                        class="w-8 h-8 rounded-xl bg-telkom-50 dark:bg-telkom-950/50 text-telkom-600 dark:text-telkom-400 flex items-center justify-center shrink-0">
                                        <iconify-icon icon="{{ str_contains((string) ($app['icon']), ':') ? $app['icon'] : 'lucide:' . ($app['icon']) }}" class="text-base" aria-hidden="true"></iconify-icon>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-sm text-gray-900 dark:text-white">{{ $app['name'] }}
                                        </h4>
                                        @if ($isComingSoon)
                                            <span class="text-[11px] text-amber-600 dark:text-amber-400 font-medium">Dalam
                                                Tahap Pengembangan</span>
                                        @else
                                            <span class="text-[11px] text-gray-400">{{ count($perms) }} hak akses
                                                tersedia</span>
                                        @endif
                                    </div>
                                </div>

                                @if ($isComingSoon)
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200/60 dark:border-amber-900/60">
                                        <iconify-icon icon="lucide:clock" class="text-sm" aria-hidden="true"></iconify-icon> Segera Hadir
                                    </span>
                                @elseif (count($perms) > 0)
                                    <div class="flex items-center gap-1.5">
                                        <x-button type="button" variant="table-primary" size="table" onclick="toggleAppGroup('{{ $app['slug'] }}', true)">
                                            Pilih Semua
                                        </x-button>
                                        <x-button type="button" variant="secondary" size="table" onclick="toggleAppGroup('{{ $app['slug'] }}', false)">
                                            Batal
                                        </x-button>
                                    </div>
                                @endif
                            </div>

                            @if ($isComingSoon)
                                <div
                                    class="rounded-2xl border border-dashed border-gray-200 dark:border-gray-800 p-6 text-center bg-gray-50/40 dark:bg-gray-900/40 flex flex-col items-center justify-center">
                                    <div
                                        class="w-10 h-10 rounded-full bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-2">
                                        <iconify-icon icon="lucide:sparkles" class="text-xl" aria-hidden="true"></iconify-icon>
                                    </div>
                                    <h5 class="text-xs font-bold text-gray-900 dark:text-white">Modul {{ $app['name'] }}
                                        Sedang Disiapkan</h5>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 max-w-md">
                                        {{ $app['description'] }}</p>
                                    <div
                                        class="inline-flex items-center gap-2 mt-3.5 px-3 py-1 rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-[11px] font-medium text-gray-500 dark:text-gray-400">
                                        Hak akses granular modul ini akan aktif otomatis setelah fitur dirilis
                                    </div>
                                </div>
                            @elseif (count($perms) === 0)
                                <div
                                    class="rounded-2xl border border-dashed border-gray-200 dark:border-gray-800 p-5 text-center bg-gray-50/40 dark:bg-gray-900/40 flex flex-col items-center justify-center">
                                    <div
                                        class="w-10 h-10 rounded-full bg-telkom-50 dark:bg-telkom-950/50 text-telkom-600 dark:text-telkom-400 flex items-center justify-center mb-2">
                                        <iconify-icon icon="lucide:check-circle-2" class="text-xl" aria-hidden="true"></iconify-icon>
                                    </div>
                                    <h5 class="text-xs font-bold text-gray-900 dark:text-white">Akses Standar Terbuka</h5>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 max-w-md">
                                        {{ $app['description'] }}</p>
                                    <p class="text-[11px] text-gray-400 mt-2">Semua pengguna terotentikasi dapat mengakses
                                        pembuatan tiket dan layanan Luna AI.</p>
                                </div>
                            @else
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    @foreach ($perms as $perm)
                                        @php
                                            $isGranted = in_array($perm['name'], $userAllPermissions);
                                        @endphp
                                        <div
                                            class="flex items-center justify-between p-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl hover:border-gray-300 dark:hover:border-gray-700 transition-colors">
                                            <div class="pr-3 min-w-0">
                                                <p class="text-xs font-bold text-gray-900 dark:text-white truncate">
                                                    {{ $perm['label'] }}</p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 leading-snug">
                                                    {{ $perm['desc'] }}</p>
                                                <span
                                                    class="text-[10px] text-gray-400 dark:text-gray-500 font-mono mt-0.5 block truncate">{{ $perm['name'] }}</span>
                                            </div>
                                            <x-status-toggle
                                                name="user_permissions[]"
                                                id="perm-{{ $perm['name'] }}"
                                                :value="$perm['name']"
                                                :checked="$isGranted"
                                                :include-hidden="false"
                                                :show-label="false"
                                                data-app="{{ $app['slug'] }}"
                                                class="perm-checkbox" />
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </form>

        {{-- Floating Action Bar --}}
        <div class="fixed bottom-6 inset-x-0 z-40 flex justify-center px-4 pointer-events-none">
            <div
                class="bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border border-gray-200 dark:border-gray-800 shadow-2xl rounded-2xl px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-6 pointer-events-auto max-w-xl w-full">
                <div class="flex items-center gap-2.5 text-xs text-gray-600 dark:text-gray-300 min-w-0">
                    <iconify-icon icon="lucide:shield-check" class="text-base text-telkom-600 shrink-0" aria-hidden="true"></iconify-icon>
                    <span class="truncate">Konfigurasi hak akses <strong
                            class="text-gray-900 dark:text-white">{{ $user->name }}</strong></span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <x-button variant="ghost" size="sm" href="{{ route('role-permission') }}">
                        Batal
                    </x-button>
                    <x-button type="submit" form="rolePermissionForm" variant="primary" size="sm" icon="check">
                        Simpan
                    </x-button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            const roleDefaultPermissions = @js($roleDefaultPermissions);

            function toggleAppGroup(appSlug, state) {
                const checkboxes = document.querySelectorAll(`input[data-app="${appSlug}"]`);
                checkboxes.forEach(chk => {
                    chk.checked = state;
                });
            }

            function toggleAllGlobal(state) {
                const checkboxes = document.querySelectorAll('input.perm-checkbox');
                checkboxes.forEach(chk => {
                    chk.checked = state;
                });
            }

            function syncRoleCardSelection(selectedRole) {
                const activeClasses = ['border-telkom-600', 'bg-telkom-50/20', 'dark:bg-telkom-950/20'];
                const inactiveClasses = ['border-gray-200', 'dark:border-gray-800', 'bg-white', 'dark:bg-gray-900'];

                document.querySelectorAll('[data-role-card]').forEach(card => {
                    const isSelected = card.getAttribute('data-role-card') === selectedRole;
                    activeClasses.forEach(cls => card.classList.toggle(cls, isSelected));
                    inactiveClasses.forEach(cls => card.classList.toggle(cls, !isSelected));
                });
            }

            document.querySelectorAll('input[name="user_role"]').forEach(radio => {
                radio.addEventListener('change', function () {
                    const selectedRole = this.value;
                    const defaults = new Set(roleDefaultPermissions[selectedRole] || []);

                    syncRoleCardSelection(selectedRole);

                    document.querySelectorAll('input.perm-checkbox').forEach(chk => {
                        chk.checked = defaults.has(chk.value);
                    });
                });
            });
        </script>
    @endpush
@endsection
