@extends('layouts.app-layout')

@section('title', 'Preferensi Auto-Assign')
@section('subtitle', 'Atur routing unit, PIC prioritas, ukuran tim default, dan eligibilitas PIC untuk e-Ticket PuTI')

@section('content')
    @php
        $initialTab = request('tab') === 'staff' ? 'staff' : 'services';

        $controlClass =
            'w-full h-[38px] px-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 text-xs font-medium text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-telkom-500/20 focus:border-telkom-500 transition';

        $serviceInitialMap = $services
            ->mapWithKeys(fn($s) => [
                (string) $s->id => [
                    'default_unit_id' => $s->default_unit_id ? (string) $s->default_unit_id : '',
                    'preferred_pic_id' => $s->preferred_pic_id ? (string) $s->preferred_pic_id : '',
                    'default_team_size' => (int) ($s->default_team_size ?? 1),
                ],
            ])
            ->all();

        $staffInitialMap = $staffMembers
            ->mapWithKeys(fn($m) => [
                (string) $m->id => [
                    'can_be_pic' => (bool) ($m->can_be_pic ?? true),
                    'preferred_service_ids' => $m->preferredServices
                        ->pluck('id')
                        ->map(fn($id) => (string) $id)
                        ->sort()
                        ->values()
                        ->all(),
                ],
            ])
            ->all();
    @endphp

    <div class="space-y-6 pb-24" x-data="routingPreferencesPage({
        initialTab: @js($initialTab),
        serviceOriginals: @js($serviceInitialMap),
        staffOriginals: @js($staffInitialMap),
    })">
        <!-- Header & Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">
                    Preferensi Auto-Assign Tiket
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Ubah beberapa layanan atau pegawai sekaligus, lalu simpan dalam satu klik melalui tombol melayang di bawah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-button :href="route('ticket.tasks')" variant="secondary" size="sm" icon="clipboard-list">
                    Kembali ke Task Board
                </x-button>

                @can('manage-master-data')
                    <x-button :href="route('admin.master-data.index', ['tab' => 'services'])" variant="table-primary" size="sm"
                        icon="database">
                        Master Data & CSV
                    </x-button>
                @endcan
            </div>
        </div>

        <!-- Flash Alerts -->
        @if (session('success'))
            <div
                class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-400 text-xs font-semibold flex items-center gap-2">
                <iconify-icon icon="lucide:check-circle" class="text-base shrink-0" aria-hidden="true"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div
                class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-400 text-xs font-semibold space-y-1">
                @foreach ($errors->all() as $error)
                    <p class="flex items-center gap-2">
                        <iconify-icon icon="lucide:alert-triangle" class="text-base shrink-0" aria-hidden="true"></iconify-icon>
                        <span>{{ $error }}</span>
                    </p>
                @endforeach
            </div>
        @endif

        <!-- Priority Summary Banner -->
        <div
            class="p-4 rounded-2xl bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 shadow-xs grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div class="flex items-start gap-2.5">
                <span
                    class="w-6 h-6 rounded-lg bg-telkom-50 dark:bg-telkom-950/50 text-telkom-600 dark:text-telkom-400 font-bold flex items-center justify-center shrink-0">1</span>
                <div>
                    <p class="font-semibold text-gray-900 dark:text-white">PIC Prioritas (Tier 0)</p>
                    <p class="text-gray-500 dark:text-gray-400 mt-0.5">Dipilih lebih dulu jika hadir, sedang shift aktif, dan berstatus Boleh PIC.</p>
                </div>
            </div>
            <div class="flex items-start gap-2.5">
                <span
                    class="w-6 h-6 rounded-lg bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 font-bold flex items-center justify-center shrink-0">2</span>
                <div>
                    <p class="font-semibold text-gray-900 dark:text-white">Unit Default (Tier 1)</p>
                    <p class="text-gray-500 dark:text-gray-400 mt-0.5">Staf atau student staff di unit layanan dengan beban aktif terendah.</p>
                </div>
            </div>
            <div class="flex items-start gap-2.5">
                <span
                    class="w-6 h-6 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 font-bold flex items-center justify-center shrink-0">3</span>
                <div>
                    <p class="font-semibold text-gray-900 dark:text-white">Fallback Global & Ukuran Tim</p>
                    <p class="text-gray-500 dark:text-gray-400 mt-0.5">Fallback ke teknisi aktif lain jika unit kosong; default ukuran tim = 1 (PIC saja).</p>
                </div>
            </div>
        </div>

        <!-- Tabs & Cross-Tab Smart Search -->
        @php
            $serviceHaystacks = $services->map(fn ($s) => mb_strtolower($s->category . ' ' . $s->name))->values()->all();
            $staffHaystacks = $staffMembers->map(fn ($m) => mb_strtolower($m->name . ' ' . $m->username . ' ' . ($m->unit?->name ?? '')))->values()->all();
        @endphp
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-gray-200 dark:border-gray-800 pb-3">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="switchTab('services')"
                    :class="[
                        tab === 'services'
                            ? 'bg-telkom-600 text-white shadow-sm'
                            : 'bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800',
                        smartQuery.trim() !== '' && matchedServicesCount() === 0 && tab !== 'services' ? 'opacity-45' : ''
                    ]"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold active:scale-[0.98] transition duration-150">
                    <iconify-icon icon="lucide:layers" class="text-base shrink-0" aria-hidden="true"></iconify-icon>
                    <span>Routing Layanan</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold"
                        :class="tab === 'services' ? 'bg-white/20 text-white' : (smartQuery.trim() !== '' && matchedServicesCount() > 0 ? 'bg-telkom-100 text-telkom-700 dark:bg-telkom-950/60 dark:text-telkom-300 font-bold' : 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400')"
                        x-text="smartQuery.trim() !== '' ? (matchedServicesCount() + '/{{ $services->count() }}') : '{{ $services->count() }}'">
                        {{ $services->count() }}
                    </span>
                    <span x-show="dirtyServiceIds().length > 0" x-cloak
                        class="px-1.5 py-0.5 rounded-full bg-amber-400 text-gray-900 text-[10px] font-bold"
                        x-text="dirtyServiceIds().length"></span>
                </button>

                <button type="button" @click="switchTab('staff')"
                    :class="[
                        tab === 'staff'
                            ? 'bg-telkom-600 text-white shadow-sm'
                            : 'bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800',
                        smartQuery.trim() !== '' && matchedStaffCount() === 0 && tab !== 'staff' ? 'opacity-45' : ''
                    ]"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold active:scale-[0.98] transition duration-150">
                    <iconify-icon icon="lucide:user-cog" class="text-base shrink-0" aria-hidden="true"></iconify-icon>
                    <span>Eligibilitas &amp; PIC Layanan Pegawai</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold"
                        :class="tab === 'staff' ? 'bg-white/20 text-white' : (smartQuery.trim() !== '' && matchedStaffCount() > 0 ? 'bg-telkom-100 text-telkom-700 dark:bg-telkom-950/60 dark:text-telkom-300 font-bold' : 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400')"
                        x-text="smartQuery.trim() !== '' ? (matchedStaffCount() + '/{{ $staffMembers->count() }}') : '{{ $staffMembers->count() }}'">
                        {{ $staffMembers->count() }}
                    </span>
                    <span x-show="dirtyStaffIds().length > 0" x-cloak
                        class="px-1.5 py-0.5 rounded-full bg-amber-400 text-gray-900 text-[10px] font-bold"
                        x-text="dirtyStaffIds().length"></span>
                </button>
            </div>

            <div @expand-search:change="applySmartSearch($event.detail?.value ?? '')" class="shrink-0">
                <x-expand-search name="routing_smart_search" value="" trigger-label="Cari di Semua Tab" align="right" placeholder="Cari layanan, kategori, atau pegawai..." />
            </div>
        </div>

        {{-- Cross-Tab Search Summary Banner --}}
        <div x-show="smartQuery.trim() !== ''" x-cloak
            class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 rounded-2xl border text-xs"
            :class="(matchedServicesCount() + matchedStaffCount()) > 0 ? 'bg-blue-50/70 dark:bg-blue-950/30 border-blue-200 dark:border-blue-900 text-blue-800 dark:text-blue-200' : 'bg-amber-50/80 dark:bg-amber-950/30 border-amber-200 dark:border-amber-900 text-amber-800 dark:text-amber-200'">
            <div class="flex items-center gap-2">
                <iconify-icon icon="lucide:search" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
                <span x-show="(matchedServicesCount() + matchedStaffCount()) > 0">
                    Ditemukan <strong x-text="matchedServicesCount() + matchedStaffCount()"></strong> hasil untuk "<strong x-text="smartQuery.trim()"></strong>" di tab Layanan &amp; Pegawai.
                </span>
                <span x-show="(matchedServicesCount() + matchedStaffCount()) === 0">
                    Tidak ada hasil cocok untuk "<strong x-text="smartQuery.trim()"></strong>" di tab Layanan maupun Pegawai.
                </span>
            </div>
            <button type="button" @click="resetSmartSearch()" class="font-semibold underline hover:opacity-80 transition">
                Reset Pencarian
            </button>
        </div>

        <!-- TAB 1: Service Routing Preferences -->
        <div x-show="tab === 'services'" x-cloak class="space-y-4">
            <div
                class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-xs overflow-hidden">
                <!-- Standardized Filter Toolbar -->
                <div
                    @expand-search:change="serviceSearch = $event.detail?.value ?? ''"
                    class="p-4 border-b border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <x-expand-search name="service_search" value="" trigger-label="Cari Layanan" placeholder="Cari nama layanan atau kategori..." />
                    <div class="sm:w-64 min-w-0">
                        <select x-model="categoryFilter" data-no-select2 aria-label="Filter kategori layanan"
                            class="{{ $controlClass }}">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category }}">{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr
                                class="border-b border-gray-100 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-950/50 text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                <th class="px-5 py-3.5 min-w-[240px]">Layanan</th>
                                <th class="px-5 py-3.5 min-w-[210px]">Unit Default</th>
                                <th class="px-5 py-3.5 min-w-[240px]">PIC Prioritas</th>
                                <th class="px-5 py-3.5 w-40">Ukuran Tim</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($services as $service)
                                @php
                                    $sid = (string) $service->id;
                                    $searchHaystack = mb_strtolower($service->category . ' ' . $service->name);
                                @endphp
                                <tr x-show="(categoryFilter === '' || categoryFilter === @js($service->category)) && (serviceSearch.trim() === '' || @js($searchHaystack).includes(serviceSearch.trim().toLowerCase()))"
                                    :class="isServiceDirty(@js($sid)) ? 'bg-telkom-50/40 dark:bg-telkom-950/20' : 'hover:bg-gray-50/60 dark:hover:bg-gray-800/30'"
                                    class="transition">
                                    <td class="px-5 py-3.5 align-middle">
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-gray-900 dark:text-white">{{ $service->name }}</span>
                                            <span x-show="isServiceDirty(@js($sid))" x-cloak
                                                class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-semibold">
                                                Diubah
                                            </span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                            <span
                                                class="px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-[10px] font-semibold text-gray-600 dark:text-gray-300">
                                                {{ $service->category }}
                                            </span>
                                            <span
                                                class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $service->authority === 'central' ? 'bg-orange-50 text-orange-700 dark:bg-orange-950/40 dark:text-orange-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' }}">
                                                {{ $service->authority === 'central' ? 'Pusat' : 'Lokal' }}
                                            </span>
                                            @if (!$service->is_active)
                                                <span
                                                    class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300 text-[10px] font-semibold">
                                                    Nonaktif
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-5 py-3.5 align-middle">
                                        <select data-no-select2
                                            aria-label="Unit default untuk {{ $service->name }}"
                                            x-model="serviceDrafts[@js($sid)].default_unit_id"
                                            class="{{ $controlClass }}">
                                            <option value="">-- Otomatis / Bebas --</option>
                                            @foreach ($units as $unit)
                                                <option value="{{ $unit->id }}">
                                                    {{ $unit->name }} ({{ $unit->code }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>

                                    <td class="px-5 py-3.5 align-middle">
                                        <select
                                            data-service-pic-id="{{ $sid }}"
                                            placeholder="-- Tanpa PIC Prioritas --"
                                            aria-label="PIC prioritas untuk {{ $service->name }}"
                                            @change="serviceDrafts[@js($sid)].preferred_pic_id = $event.target.value"
                                            class="{{ $controlClass }}">
                                            <option value="">-- Tanpa PIC Prioritas --</option>
                                            @foreach ($picCandidates as $candidate)
                                                <option value="{{ $candidate->id }}"
                                                    data-selection-label="{{ $candidate->name }}"
                                                    {{ (int) $service->preferred_pic_id === (int) $candidate->id ? 'selected' : '' }}>
                                                    {{ $candidate->name }}
                                                    @if ($candidate->unit?->code)
                                                        [{{ $candidate->unit->code }}]
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>

                                    <td class="px-5 py-3.5 align-middle">
                                        <select data-no-select2
                                            aria-label="Ukuran tim default untuk {{ $service->name }}"
                                            x-model.number="serviceDrafts[@js($sid)].default_team_size"
                                            class="{{ $controlClass }}">
                                            @for ($size = 1; $size <= 5; $size++)
                                                <option value="{{ $size }}">
                                                    {{ $size }} orang{{ $size === 1 ? ' (PIC)' : '' }}
                                                </option>
                                            @endfor
                                        </select>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-gray-400">
                                        Belum ada katalog layanan yang terdaftar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: Staff PIC Eligibility & Multi-Select PIC Layanan -->
        <div x-show="tab === 'staff'" x-cloak class="space-y-4">
            <div
                class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-xs overflow-hidden">
                <!-- Standardized Filter Toolbar -->
                <div @expand-search:change="staffSearch = $event.detail?.value ?? ''"
                    class="p-4 border-b border-gray-100 dark:border-gray-800 flex items-center">
                    <x-expand-search name="staff_search" value="" trigger-label="Cari Pegawai" placeholder="Cari nama pegawai, username, atau unit..." />
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr
                                class="border-b border-gray-100 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-950/50 text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                <th class="px-5 py-3.5 min-w-[220px]">Pegawai</th>
                                <th class="px-5 py-3.5 w-48">Eligibilitas PIC</th>
                                <th class="px-5 py-3.5 min-w-[320px]">PIC Layanan Prioritas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($staffMembers as $member)
                                @php
                                    $uid = (string) $member->id;
                                    $memberServiceIds = $member->preferredServices->pluck('id')->map(fn($id) => (int) $id)->all();
                                    $memberSearch = mb_strtolower(
                                        $member->name . ' ' . $member->username . ' ' . ($member->unit?->name ?? ''),
                                    );
                                @endphp
                                <tr x-show="staffSearch.trim() === '' || @js($memberSearch).includes(staffSearch.trim().toLowerCase())"
                                    :class="isStaffDirty(@js($uid)) ? 'bg-telkom-50/40 dark:bg-telkom-950/20' : 'hover:bg-gray-50/60 dark:hover:bg-gray-800/30'"
                                    class="transition">
                                    <td class="px-5 py-3.5 align-middle">
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-gray-900 dark:text-white">{{ $member->name }}</span>
                                            <span x-show="isStaffDirty(@js($uid))" x-cloak
                                                class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-semibold">
                                                Diubah
                                            </span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                            <span class="text-[11px] text-gray-400">{{ $member->username }}</span>
                                            @foreach ($member->roles as $role)
                                                <span
                                                    class="px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-[10px] font-semibold text-gray-600 dark:text-gray-300">
                                                    {{ $role->name }}
                                                </span>
                                            @endforeach
                                            @if ($member->unit?->code)
                                                <span
                                                    class="px-2 py-0.5 rounded-full bg-blue-50 dark:bg-blue-950/40 text-[10px] font-semibold text-blue-700 dark:text-blue-300">
                                                    {{ $member->unit->code }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-5 py-3.5 align-middle">
                                        <x-status-toggle
                                            id="staff-pic-{{ $uid }}"
                                            :include-hidden="false"
                                            x-model="staffDrafts[{{ Js::from($uid) }}].can_be_pic"
                                            @change="onToggleStaffCanBePic({{ Js::from($uid) }})">
                                            <span x-text="staffDrafts[@js($uid)].can_be_pic ? 'Boleh PIC' : 'Non-PIC (Tim)'"></span>
                                        </x-status-toggle>
                                    </td>

                                    <td class="px-5 py-3.5 align-middle">
                                        <select multiple
                                            data-staff-services-id="{{ $uid }}"
                                            placeholder="Pilih satu atau lebih layanan..."
                                            :disabled="!staffDrafts[@js($uid)].can_be_pic"
                                            @change="syncStaffServicesFromDom(@js($uid), $event.target)"
                                            class="{{ $controlClass }}">
                                            @foreach ($services as $svcOption)
                                                <option value="{{ $svcOption->id }}"
                                                    {{ in_array((int) $svcOption->id, $memberServiceIds, true) ? 'selected' : '' }}>
                                                    {{ $svcOption->name }} ({{ $svcOption->category }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <p x-show="!staffDrafts[@js($uid)].can_be_pic" x-cloak
                                            class="text-[10px] text-gray-400 mt-1">
                                            Non-PIC tidak dapat menjadi PIC prioritas layanan (semua layanan terpilih akan direset saat disimpan).
                                        </p>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-10 text-center text-gray-400">
                                        Tidak ada staf ticketing aktif ditemukan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Hidden Bulk Forms -->
        <form x-ref="bulkServicesForm" action="{{ route('ticket.routing.services.bulk-update') }}" method="POST" class="hidden">
            @csrf
            @method('PATCH')
            <div x-ref="bulkServicesInputs"></div>
        </form>

        <form x-ref="bulkStaffForm" action="{{ route('ticket.routing.staff.bulk-update') }}" method="POST" class="hidden">
            @csrf
            @method('PATCH')
            <div x-ref="bulkStaffInputs"></div>
        </form>

        <!-- Floating Save Bar -->
        <div x-show="activeDirtyCount() > 0"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 translate-y-2 scale-[0.97]"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-[0.97]"
            x-cloak
            class="fixed bottom-5 left-1/2 -translate-x-1/2 z-40 w-[calc(100%-2rem)] max-w-2xl">
            <div
                class="px-4 py-3 rounded-2xl bg-gray-900 dark:bg-gray-800 text-white shadow-2xl border border-gray-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 text-xs">
                    <span
                        class="w-7 h-7 rounded-xl bg-amber-400/20 text-amber-300 font-bold flex items-center justify-center shrink-0"
                        x-text="activeDirtyCount()"></span>
                    <div>
                        <p class="font-semibold text-white">
                            <span x-text="activeDirtyCount()"></span>
                            <span x-text="tab === 'services' ? 'layanan memiliki perubahan belum disimpan' : 'pegawai memiliki perubahan belum disimpan'"></span>
                        </p>
                        <p class="text-[11px] text-gray-300">
                            Klik simpan untuk menerapkan semua perubahan sekaligus.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0">
                    <x-button type="button" variant="secondary" size="sm" @click="resetActiveTab()"
                        x-bind:disabled="submitting" class="!bg-gray-800 hover:!bg-gray-700 !text-gray-200 border border-gray-600">
                        Reset
                    </x-button>
                    <x-button type="button" variant="primary" size="sm" icon="save" @click="submitActiveBulk()"
                        x-bind:disabled="submitting">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Semua Perubahan'">Simpan Semua Perubahan</span>
                    </x-button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function routingPreferencesPage(config) {
                const clone = (obj) => JSON.parse(JSON.stringify(obj));

                return {
                    tab: config.initialTab || 'services',
                    smartQuery: '',
                    serviceSearch: '',
                    categoryFilter: '',
                    staffSearch: '',
                    serviceHaystacks: @js($serviceHaystacks),
                    staffHaystacks: @js($staffHaystacks),
                    submitting: false,
                    serviceOriginals: config.serviceOriginals || {},
                    serviceDrafts: clone(config.serviceOriginals || {}),
                    staffOriginals: config.staffOriginals || {},
                    staffDrafts: clone(config.staffOriginals || {}),

                    matchedServicesCount() {
                        const q = this.smartQuery.trim().toLowerCase();
                        if (!q) return this.serviceHaystacks.length;
                        return this.serviceHaystacks.filter((h) => h.includes(q)).length;
                    },

                    matchedStaffCount() {
                        const q = this.smartQuery.trim().toLowerCase();
                        if (!q) return this.staffHaystacks.length;
                        return this.staffHaystacks.filter((h) => h.includes(q)).length;
                    },

                    applySmartSearch(rawTerm) {
                        const val = String(rawTerm ?? '');
                        this.smartQuery = val;
                        this.serviceSearch = val;
                        this.staffSearch = val;
                        const q = val.trim();
                        if (q !== '') {
                            if (this.tab === 'services' && this.matchedServicesCount() === 0 && this.matchedStaffCount() > 0) {
                                this.switchTab('staff');
                            } else if (this.tab === 'staff' && this.matchedStaffCount() === 0 && this.matchedServicesCount() > 0) {
                                this.switchTab('services');
                            }
                        }
                    },

                    resetSmartSearch() {
                        this.applySmartSearch('');
                        window.dispatchEvent(new CustomEvent('expand-search:reset'));
                    },

                    init() {
                        this.$nextTick(() => {
                            this.bindSelect2Listeners();
                        });
                    },

                    switchTab(nextTab) {
                        this.tab = nextTab;
                        this.$nextTick(() => {
                            if (typeof window.initSelect2Auto === 'function') {
                                window.initSelect2Auto();
                            }
                            this.bindSelect2Listeners();
                        });
                    },

                    bindSelect2Listeners() {
                        if (typeof jQuery === 'undefined') return;

                        jQuery('[data-service-pic-id]').off('change.routingPic').on('change.routingPic', (e) => {
                            const id = e.currentTarget.getAttribute('data-service-pic-id');
                            if (id && this.serviceDrafts[id]) {
                                this.serviceDrafts[id].preferred_pic_id = String(jQuery(e.currentTarget).val() || '');
                            }
                        });

                        jQuery('[data-staff-services-id]').off('change.routingStaffSvc').on('change.routingStaffSvc', (e) => {
                            const id = e.currentTarget.getAttribute('data-staff-services-id');
                            if (id && this.staffDrafts[id]) {
                                const raw = jQuery(e.currentTarget).val() || [];
                                this.staffDrafts[id].preferred_service_ids = (Array.isArray(raw) ? raw : [raw])
                                    .map((v) => String(v))
                                    .filter(Boolean)
                                    .sort();
                            }
                        });
                    },

                    onToggleStaffCanBePic(uid) {
                        const draft = this.staffDrafts[uid];
                        if (!draft) return;
                        if (!draft.can_be_pic) {
                            draft.preferred_service_ids = [];
                            if (typeof jQuery !== 'undefined') {
                                const $el = jQuery(`[data-staff-services-id="${uid}"]`);
                                $el.val([]).trigger('change.select2');
                            }
                        }
                    },

                    syncStaffServicesFromDom(uid, selectEl) {
                        if (!this.staffDrafts[uid] || !selectEl) return;
                        const selected = Array.from(selectEl.selectedOptions)
                            .map((opt) => String(opt.value))
                            .filter(Boolean)
                            .sort();
                        this.staffDrafts[uid].preferred_service_ids = selected;
                    },

                    isServiceDirty(id) {
                        const orig = this.serviceOriginals[id];
                        const draft = this.serviceDrafts[id];
                        if (!orig || !draft) return false;

                        return String(orig.default_unit_id || '') !== String(draft.default_unit_id || '') ||
                            String(orig.preferred_pic_id || '') !== String(draft.preferred_pic_id || '') ||
                            Number(orig.default_team_size) !== Number(draft.default_team_size);
                    },

                    isStaffDirty(id) {
                        const orig = this.staffOriginals[id];
                        const draft = this.staffDrafts[id];
                        if (!orig || !draft) return false;

                        const origSvcs = [...(orig.preferred_service_ids || [])].sort().join(',');
                        const draftSvcs = [...(draft.preferred_service_ids || [])].sort().join(',');

                        return Boolean(orig.can_be_pic) !== Boolean(draft.can_be_pic) || origSvcs !== draftSvcs;
                    },

                    dirtyServiceIds() {
                        return Object.keys(this.serviceDrafts).filter((id) => this.isServiceDirty(id));
                    },

                    dirtyStaffIds() {
                        return Object.keys(this.staffDrafts).filter((id) => this.isStaffDirty(id));
                    },

                    activeDirtyCount() {
                        return this.tab === 'services' ? this.dirtyServiceIds().length : this.dirtyStaffIds().length;
                    },

                    resetActiveTab() {
                        const url = new URL(window.location.href);
                        url.searchParams.set('tab', this.tab);
                        window.location.href = url.toString();
                    },

                    appendHidden(container, name, value) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = name;
                        input.value = value ?? '';
                        container.appendChild(input);
                    },

                    submitActiveBulk() {
                        if (this.submitting || this.activeDirtyCount() === 0) return;
                        this.submitting = true;
                        setTimeout(() => {
                            this.submitting = false;
                        }, 10000);

                        if (this.tab === 'services') {
                            const container = this.$refs.bulkServicesInputs;
                            container.innerHTML = '';
                            this.dirtyServiceIds().forEach((id, index) => {
                                const row = this.serviceDrafts[id];
                                this.appendHidden(container, `items[${index}][id]`, id);
                                this.appendHidden(container, `items[${index}][default_unit_id]`, row.default_unit_id || '');
                                this.appendHidden(container, `items[${index}][preferred_pic_id]`, row.preferred_pic_id || '');
                                this.appendHidden(container, `items[${index}][default_team_size]`, String(row.default_team_size || 1));
                            });
                            this.$refs.bulkServicesForm.submit();
                            return;
                        }

                        const container = this.$refs.bulkStaffInputs;
                        container.innerHTML = '';
                        this.dirtyStaffIds().forEach((id, index) => {
                            const row = this.staffDrafts[id];
                            this.appendHidden(container, `items[${index}][id]`, id);
                            this.appendHidden(container, `items[${index}][can_be_pic]`, row.can_be_pic ? '1' : '0');
                            (row.preferred_service_ids || []).forEach((serviceId) => {
                                this.appendHidden(container, `items[${index}][preferred_service_ids][]`, serviceId);
                            });
                        });
                        this.$refs.bulkStaffForm.submit();
                    },
                };
            }
        </script>
    @endpush
@endsection
