@extends('layouts.app-layout')

@section('title', 'Manajemen Inventaris Aset IT PuTI')
@section('subtitle', 'Pencatatan aset fisik & lisensi digital, import massal, dan sinkronisasi tiket')

@section('content')
    <div x-data="{
        openAddModal: false,
        openExcelModal: false,
        newAssetType: 'physical',
        selectedAssetIds: [],
        allAssetIds: {{ Js::from($items->pluck('id')->all()) }}
    }" class="space-y-6">

        @if (session('success'))
            <div
                class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-400 text-sm font-semibold flex items-center gap-2">
                <iconify-icon icon="lucide:check-circle" class="text-xl shrink-0" aria-hidden="true"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('warning'))
            <div
                class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-amber-700 dark:text-amber-400 text-sm font-semibold flex items-center gap-2">
                <iconify-icon icon="lucide:alert-triangle" class="text-xl shrink-0" aria-hidden="true"></iconify-icon>
                <span>{{ session('warning') }}</span>
            </div>
        @endif

        <x-maintenance-overdue-banner />

        @if (session('error'))
            <div
                class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-400 text-sm font-semibold flex items-center gap-2">
                <iconify-icon icon="lucide:x-circle" class="text-xl shrink-0" aria-hidden="true"></iconify-icon>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Top Action Bar -->
        <div
            class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-white dark:bg-gray-900 p-6 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-sm">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white flex items-center gap-2 flex-wrap">
                    <span>Inventaris Aset Fisik & Digital</span>
                    <span id="inventoryIndexLiveBadge"
                        class="hidden inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900">
                        <iconify-icon icon="lucide:radio" class="text-xs shrink-0" aria-hidden="true"></iconify-icon>
                        <span>Live</span>
                    </span>
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Kelola perangkat keras dan lisensi digital/software dengan pemantauan status serta kondisi terkini.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                <x-button type="button" variant="secondary" size="md" icon="file-spreadsheet" @click="openExcelModal = true">
                    Import Excel
                </x-button>

                <x-button variant="secondary" size="md" icon="table" href="{{ route('inventory.bulk-input') }}">
                    Bulk Input
                </x-button>

                <x-button type="button" variant="primary" size="md" icon="plus-circle" @click="openAddModal = true">
                    + Tambah Aset
                </x-button>
            </div>
        </div>

        <!-- KPI Stats -->
        <div data-inventory-stats class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
                <div class="flex items-center justify-between text-gray-500 text-xs font-semibold uppercase">
                    <span>Total Aset</span>
                    <iconify-icon icon="lucide:package" class="text-base" aria-hidden="true"></iconify-icon>
                </div>
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['total'] }}</p>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
                <div
                    class="flex items-center justify-between text-blue-600 dark:text-blue-400 text-xs font-semibold uppercase">
                    <span>Aset Fisik</span>
                    <iconify-icon icon="lucide:cpu" class="text-base" aria-hidden="true"></iconify-icon>
                </div>
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['physical'] }}</p>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
                <div
                    class="flex items-center justify-between text-purple-600 dark:text-purple-400 text-xs font-semibold uppercase">
                    <span>Lisensi Digital</span>
                    <iconify-icon icon="lucide:cloud" class="text-base" aria-hidden="true"></iconify-icon>
                </div>
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['digital'] }}</p>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
                <div
                    class="flex items-center justify-between text-emerald-600 dark:text-emerald-400 text-xs font-semibold uppercase">
                    <span>Baik / Normal</span>
                    <iconify-icon icon="lucide:check-circle-2" class="text-base" aria-hidden="true"></iconify-icon>
                </div>
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['good'] }}</p>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
                <div
                    class="flex items-center justify-between text-amber-600 dark:text-amber-400 text-xs font-semibold uppercase">
                    <span>Dalam Perbaikan</span>
                    <iconify-icon icon="lucide:wrench" class="text-base" aria-hidden="true"></iconify-icon>
                </div>
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['maintenance'] }}</p>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
                <div
                    class="flex items-center justify-between text-rose-600 dark:text-rose-400 text-xs font-semibold uppercase">
                    <span>Rusak / Kendala</span>
                    <iconify-icon icon="lucide:alert-octagon" class="text-base" aria-hidden="true"></iconify-icon>
                </div>
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['damaged'] }}</p>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
            <form action="{{ route('inventory.index') }}" method="GET"
                class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Pencarian</label>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Kode, nama, SN, lisensi..."
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Tipe Aset</label>
                    <select name="asset_type"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        <option value="">-- Semua Tipe --</option>
                        <option value="physical" {{ request('asset_type') === 'physical' ? 'selected' : '' }}>Fisik
                            (Hardware)</option>
                        <option value="digital" {{ request('asset_type') === 'digital' ? 'selected' : '' }}>Digital
                            (Lisensi / Cloud)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Kategori</label>
                    <select name="category"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        <option value="">-- Semua Kategori --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>
                                {{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Gedung</label>
                    <select name="building_id"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        <option value="">-- Semua Gedung --</option>
                        @foreach ($buildings as $bld)
                            <option value="{{ $bld->id }}"
                                {{ request('building_id') == $bld->id ? 'selected' : '' }}>{{ $bld->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Lantai</label>
                    <select name="floor_id"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        <option value="">-- Semua Lantai --</option>
                        @foreach ($floors as $flr)
                            <option value="{{ $flr->id }}" {{ request('floor_id') == $flr->id ? 'selected' : '' }}>
                                {{ $flr->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <x-button type="submit" variant="primary" size="sm" icon="search" class="flex-1">
                        Filter
                    </x-button>
                    <x-button variant="ghost" size="sm" href="{{ route('inventory.index') }}">
                        Reset
                    </x-button>
                </div>
            </form>
        </div>

        <!-- Assets Table -->
        @can('manage-inventory')
            <div x-show="selectedAssetIds.length > 0" x-cloak
                class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-slate-900 text-white dark:bg-gray-800 text-xs">
                <span class="font-semibold">
                    <span x-text="selectedAssetIds.length"></span> aset dipilih
                </span>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('inventory.bulk-action') }}"
                        data-confirm-title="Aset terpilih akan diafkirkan"
                        data-confirm="Status aset yang dipilih akan diubah menjadi Afkir. Aset yang terikat tiket atau pemeliharaan aktif akan dilewati."
                        data-confirm-button="Ya, Afkirkan">
                        @csrf
                        <input type="hidden" name="action" value="retire">
                        <template x-for="id in selectedAssetIds" :key="'iret-' + id">
                            <input type="hidden" name="ids[]" :value="id">
                        </template>
                        <x-button type="submit" variant="warning" size="sm">
                            Afkirkan Terpilih
                        </x-button>
                    </form>
                    <form method="POST" action="{{ route('inventory.bulk-action') }}"
                        data-confirm-title="Aset terpilih akan dihapus permanen"
                        data-confirm="Data aset yang dipilih akan hilang dan tidak akan bisa dikembalikan. Aset yang terikat tiket atau pemeliharaan aktif akan dilewati."
                        data-confirm-button="Ya, Hapus">
                        @csrf
                        <input type="hidden" name="action" value="delete">
                        <template x-for="id in selectedAssetIds" :key="'idel-' + id">
                            <input type="hidden" name="ids[]" :value="id">
                        </template>
                        <x-button type="submit" variant="danger" size="sm">
                            Hapus Terpilih
                        </x-button>
                    </form>
                    <x-button type="button" variant="ghost" size="sm" @click="selectedAssetIds = []"
                        class="!bg-white/10 hover:!bg-white/20 !text-white">
                        Batal
                    </x-button>
                </div>
            </div>
        @endcan

        <div data-inventory-table-card
            class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
            @if ($items->isEmpty())
                <div class="p-12 text-center">
                    <div
                        class="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center mx-auto mb-3 text-gray-400">
                        <iconify-icon icon="lucide:inbox" class="text-2xl" aria-hidden="true"></iconify-icon>
                    </div>
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Belum ada aset inventaris yang sesuai
                        dengan filter.</p>
                    <p class="text-xs text-gray-500 mt-1">Tambahkan aset baru melalui tombol di atas.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="bg-gray-50 dark:bg-gray-800/60 text-gray-600 dark:text-gray-400 text-xs font-semibold uppercase">
                            <tr>
                                @can('manage-inventory')
                                    <th class="px-4 py-3.5 w-10">
                                        <input type="checkbox" aria-label="Pilih semua aset"
                                            :checked="allAssetIds.length > 0 && selectedAssetIds.length === allAssetIds.length"
                                            @change="selectedAssetIds = $event.target.checked ? [...allAssetIds] : []"
                                            class="rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                                    </th>
                                @endcan
                                <th class="px-5 py-3.5 whitespace-nowrap">Kode</th>
                                <th class="px-5 py-3.5">Nama & Info Aset</th>
                                <th class="px-4 py-3.5">Kategori</th>
                                <th class="px-4 py-3.5">Lokasi / Detail Akses</th>
                                <th class="px-4 py-3.5 whitespace-nowrap">Status & Kondisi</th>
                                <th class="px-4 py-3.5 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-700 dark:text-gray-300">
                            @foreach ($items as $item)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-850/50 transition-colors">
                                    @can('manage-inventory')
                                        <td class="px-4 py-4 align-top">
                                            <input type="checkbox" value="{{ $item->id }}" x-model.number="selectedAssetIds"
                                                aria-label="Pilih aset {{ $item->asset_code }}"
                                                class="rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                                        </td>
                                    @endcan
                                    <!-- 1. Kode -->
                                    <td class="px-5 py-4 whitespace-nowrap align-top">
                                        <div
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-purple-50 dark:bg-purple-950/50 border border-purple-200/80 dark:border-purple-800/60 font-mono font-bold text-xs text-purple-700 dark:text-purple-300 shadow-xs">
                                            <span>{{ $item->asset_code }}</span>
                                        </div>
                                    </td>

                                    <!-- 2. Nama & Info Aset (Jenis di bawah nama, siklus & pembaruan/maintenance hanya jika ada + reminder) -->
                                    <td class="px-5 py-4 align-top">
                                        <a href="{{ route('inventory.show', $item) }}"
                                            class="font-bold text-sm text-gray-900 dark:text-white hover:text-purple-600 dark:hover:text-purple-400 transition leading-snug">
                                            {{ $item->name }}
                                        </a>

                                        <!-- Jenis below nama + Short Info -->
                                        <div class="flex flex-wrap items-center gap-2 mt-1.5 text-xs">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold {{ $item->asset_type_badge_class }}">
                                                <iconify-icon icon="{{ str_contains((string) ($item->asset_type_icon), ':') ? $item->asset_type_icon : 'lucide:' . ($item->asset_type_icon) }}" class="text-xs" aria-hidden="true"></iconify-icon>
                                                {{ $item->asset_type_label }}
                                            </span>

                                            @if ($item->brand_model || $item->serial_number)
                                                <span class="text-xs text-gray-600 dark:text-gray-400">
                                                    {{ $item->brand_model }}
                                                    @if ($item->serial_number)
                                                        <span class="text-gray-400 dark:text-gray-500">• SN: <span
                                                                class="font-mono text-gray-700 dark:text-gray-300">{{ $item->serial_number }}</span></span>
                                                    @endif
                                                </span>
                                            @endif
                                        </div>

                                        <!-- Info Aset: Siklus & Pembaruan / Maintenance (hanya tampil jika diset) + Reminder Jatuh Tempo -->
                                        @if ($item->asset_type === 'digital' && ($item->billing_cycle || $item->renewal_date))
                                            <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                                                @if ($item->billing_cycle)
                                                    <span
                                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-800 text-[11px] text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                                                        <iconify-icon icon="lucide:refresh-cw" class="text-xs text-gray-400" aria-hidden="true"></iconify-icon>
                                                        Siklus: {{ $item->billing_cycle_label }}
                                                    </span>
                                                @endif

                                                @if ($item->renewal_date)
                                                    @if ($item->isRenewalOverdue())
                                                        <span
                                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300 border border-rose-300 dark:border-rose-800">
                                                            <iconify-icon icon="lucide:alert-circle" class="text-xs" aria-hidden="true"></iconify-icon>
                                                            Lewat Tempo ({{ $item->renewal_date->translatedFormat('j F Y') }})
                                                        </span>
                                                    @elseif($item->isRenewalComingSoon())
                                                        <span
                                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300 border border-amber-300 dark:border-amber-700">
                                                            <iconify-icon icon="lucide:clock" class="text-xs" aria-hidden="true"></iconify-icon>
                                                            Segera Diperbarui (H-{{ $item->renewalDaysRemaining() }} •
                                                            {{ $item->renewal_date->translatedFormat('j F Y') }})
                                                        </span>
                                                    @else
                                                        <span
                                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px]">
                                                            <iconify-icon icon="lucide:calendar" class="text-xs text-emerald-500" aria-hidden="true"></iconify-icon>
                                                            Perbarui: {{ $item->renewal_date->translatedFormat('j F Y') }}
                                                        </span>
                                                    @endif
                                                @endif
                                            </div>
                                        @elseif($item->asset_type === 'physical' && ($item->maintenance_cycle || $item->next_maintenance_date))
                                            <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                                                @if ($item->maintenance_cycle)
                                                    <span
                                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-800 text-[11px] text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                                                        <iconify-icon icon="lucide:wrench" class="text-xs text-gray-400" aria-hidden="true"></iconify-icon>
                                                        Siklus Rawat: {{ $item->maintenance_cycle_label }}
                                                    </span>
                                                @endif

                                                @if ($item->next_maintenance_date)
                                                    @if ($item->isMaintenanceOverdue())
                                                        <span
                                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300 border border-rose-300 dark:border-rose-800">
                                                            <iconify-icon icon="lucide:alert-octagon" class="text-xs" aria-hidden="true"></iconify-icon>
                                                            Maintenance Terlewat
                                                            ({{ $item->next_maintenance_date->translatedFormat('j F Y') }})
                                                        </span>
                                                    @elseif($item->isMaintenanceComingSoon())
                                                        <span
                                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300 border border-amber-300 dark:border-amber-700">
                                                            <iconify-icon icon="lucide:wrench" class="text-xs" aria-hidden="true"></iconify-icon>
                                                            Perlu Maintenance (H-{{ $item->maintenanceDaysRemaining() }} •
                                                            {{ $item->next_maintenance_date->translatedFormat('j F Y') }})
                                                        </span>
                                                    @else
                                                        <span
                                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300 border border-blue-200 dark:border-blue-800 text-[11px]">
                                                            <iconify-icon icon="lucide:calendar" class="text-xs text-blue-500" aria-hidden="true"></iconify-icon>
                                                            Jadwal Rawat:
                                                            {{ $item->next_maintenance_date->translatedFormat('j F Y') }}
                                                        </span>
                                                    @endif
                                                @endif
                                            </div>
                                        @endif
                                    </td>

                                    <!-- 3. Kategori -->
                                    <td class="px-4 py-4 text-xs align-top">
                                        <span
                                            class="inline-block px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-medium">
                                            {{ $item->category }}
                                        </span>
                                    </td>

                                    <!-- 4. Lokasi / Detail Akses -->
                                    <td class="px-4 py-4 text-xs align-top max-w-xs">
                                        @if ($item->asset_type === 'digital')
                                            @if ($item->access_url)
                                                <a href="{{ $item->access_url }}" target="_blank"
                                                    class="text-blue-600 hover:text-blue-700 dark:text-blue-400 hover:underline inline-flex items-center gap-1 font-semibold break-all">
                                                    <iconify-icon icon="lucide:external-link" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
                                                    <span class="truncate">{{ $item->access_url }}</span>
                                                </a>
                                            @else
                                                <span class="text-gray-400 italic">Akses internal / cloud</span>
                                            @endif
                                            @if ($item->access_recipients)
                                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 line-clamp-2">
                                                    <span
                                                        class="font-semibold text-gray-600 dark:text-gray-300">Penerima:</span>
                                                    {{ $item->access_recipients }}
                                                </p>
                                            @endif
                                        @else
                                            <p class="font-medium text-gray-800 dark:text-gray-200 leading-relaxed">
                                                {{ $item->display_location }}</p>
                                        @endif
                                    </td>

                                    <!-- 5. Status & Kondisi -->
                                    <td class="px-4 py-4 align-top whitespace-nowrap">
                                        <div class="flex flex-col gap-1.5 items-start">
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $item->status_badge_class }}">
                                                {{ $item->status_label }}
                                            </span>
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $item->condition_badge_class }}">
                                                {{ $item->condition_label }}
                                            </span>
                                        </div>
                                    </td>

                                    <!-- 6. Aksi -->
                                    <td class="px-4 py-4 text-center align-top whitespace-nowrap">
                                        <x-button variant="table" icon="eye" href="{{ route('inventory.show', $item) }}">
                                            Detail & Riwayat
                                        </x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-100 dark:border-gray-800">
                    {{ $items->links() }}
                </div>
            @endif
        </div>

        <!-- MODAL 1: Tambah Aset Baru (Fisik / Digital) -->
        <div x-show="openAddModal" x-cloak
            class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.away="openAddModal = false"
                class="bg-white dark:bg-gray-900 w-full max-w-2xl rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
                    <div>
                        <h3 class="font-bold text-base text-gray-900 dark:text-white">Tambah Aset Inventaris Baru</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Pilih tipe aset fisik (hardware) atau lisensi
                            digital/software</p>
                    </div>
                    <button type="button" @click="openAddModal = false" class="text-gray-400 hover:text-gray-600">
                        <iconify-icon icon="lucide:x" class="text-xl" aria-hidden="true"></iconify-icon>
                    </button>
                </div>

                <form action="{{ route('inventory.store') }}" method="POST" class="space-y-4 text-xs">
                    @csrf

                    <!-- Asset Type Selector -->
                    <div>
                        <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1.5">Tipe Aset <span
                                class="text-red-500">*</span></label>
                        <div class="grid grid-cols-2 gap-3">
                            <label
                                :class="newAssetType === 'physical' ?
                                    'border-telkom-600 bg-red-50/50 dark:bg-red-950/20 text-telkom-700 dark:text-telkom-300 font-bold' :
                                    'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400'"
                                class="flex items-center gap-3 p-3 rounded-2xl border cursor-pointer transition">
                                <input type="radio" name="asset_type" value="physical" x-model="newAssetType"
                                    class="text-telkom-600 focus:ring-telkom-500">
                                <div class="flex items-center gap-2">
                                    <iconify-icon icon="lucide:cpu" class="text-base" aria-hidden="true"></iconify-icon>
                                    <span>Aset Fisik (Hardware / Lab)</span>
                                </div>
                            </label>

                            <label
                                :class="newAssetType === 'digital' ?
                                    'border-purple-600 bg-purple-50/50 dark:bg-purple-950/20 text-purple-700 dark:text-purple-300 font-bold' :
                                    'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400'"
                                class="flex items-center gap-3 p-3 rounded-2xl border cursor-pointer transition">
                                <input type="radio" name="asset_type" value="digital" x-model="newAssetType"
                                    class="text-purple-600 focus:ring-purple-500">
                                <div class="flex items-center gap-2">
                                    <iconify-icon icon="lucide:cloud" class="text-base" aria-hidden="true"></iconify-icon>
                                    <span>Lisensi Digital / Software</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Kode Aset (Kosongkan =
                                Auto)</label>
                            <input type="text" name="asset_code" placeholder="INV-PUTI-2026-xxxx"
                                class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Kategori <span
                                    class="text-red-500">*</span></label>
                            <select name="category" required
                                class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat }}"
                                        :selected="newAssetType === 'digital' && '{{ $cat }}'
                                        === 'Digital & Lisensi Software'">
                                        {{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Nama Aset <span
                                class="text-red-500">*</span></label>
                        <input type="text" name="name" required
                            placeholder="Contoh: PC Lab RPL 01 / Lisensi Microsoft 365"
                            class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Status Operasional <span
                                    class="text-red-500">*</span></label>
                            <select name="status" required
                                class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                @foreach ($statuses as $st)
                                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Kondisi Awal <span
                                    class="text-red-500">*</span></label>
                            <select name="condition" required
                                class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                @foreach ($conditions as $cd)
                                    <option value="{{ $cd->value }}">{{ $cd->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Conditional Fields: FISIK -->
                    <template x-if="newAssetType === 'physical'">
                        <div class="space-y-3 pt-2 border-t border-dashed border-gray-200 dark:border-gray-800">
                            <p class="font-bold text-gray-800 dark:text-gray-200 text-xs">Spesifikasi & Lokasi Fisik</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Merk /
                                        Model</label>
                                    <input type="text" name="brand_model"
                                        placeholder="Dell Optiplex 7090 / Cisco Switch"
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                </div>
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Serial Number
                                        (SN)</label>
                                    <input type="text" name="serial_number" placeholder="SN-DELL-xxxx"
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 font-mono">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Gedung
                                        Kampus</label>
                                    <select name="building_id"
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                        <option value="">-- Pilih Gedung --</option>
                                        @foreach ($buildings as $b)
                                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Lantai</label>
                                    <select name="floor_id"
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                        <option value="">-- Pilih Lantai --</option>
                                        @foreach ($floors as $f)
                                            <option value="{{ $f->id }}">{{ $f->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Detail Ruangan /
                                    Posisi</label>
                                <input type="text" name="location_detail" placeholder="Ruang Lab Multimedia Meja 12"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Siklus Maintenance
                                        / Rawat Rutin</label>
                                    <select name="maintenance_cycle"
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                        <option value="">-- Tanpa Rutin --</option>
                                        <option value="weekly">Mingguan (7 Hari)</option>
                                        <option value="biweekly">2 Mingguan (14 Hari)</option>
                                        <option value="monthly">Bulanan (Monthly)</option>
                                        <option value="quarterly">Triwulan (3 Bulan)</option>
                                        <option value="semester">Semester (6 Bulan)</option>
                                        <option value="yearly">Tahunan (Yearly)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Jadwal Maintenance
                                        Berikutnya</label>
                                    <input type="date" name="next_maintenance_date"
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Conditional Fields: DIGITAL / LISENSI -->
                    <template x-if="newAssetType === 'digital'">
                        <div class="space-y-3 pt-2 border-t border-dashed border-gray-200 dark:border-gray-800">
                            <p class="font-bold text-purple-700 dark:text-purple-300 text-xs">Detail Lisensi & Akses
                                Digital</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Siklus Pembayaran
                                        Lisensi</label>
                                    <select name="billing_cycle"
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                        <option value="yearly">Tahunan (Yearly)</option>
                                        <option value="monthly">Bulanan (Monthly)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Tanggal Kapan
                                        Harus Diperbarui</label>
                                    <input type="date" name="renewal_date"
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Alamat Akses / URL
                                    Portal</label>
                                <input type="url" name="access_url"
                                    placeholder="https://admin.microsoft.com atau https://zoom.us"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                            </div>

                            <div>
                                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Akses Diberikan ke
                                    Siapa Saja (Penerima)</label>
                                <textarea name="access_recipients" rows="2"
                                    placeholder="Contoh: Seluruh Dosen Tetap, Akun admin.puti@telkomuniversity.ac.id, dsb."
                                    class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800"></textarea>
                            </div>
                        </div>
                    </template>

                    <div>
                        <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Catatan Tambahan</label>
                        <textarea name="notes" rows="2" placeholder="Catatan pembelian, vendor, garansi..."
                            class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800"></textarea>
                    </div>

                    <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-2">
                        <x-button type="button" variant="secondary" size="sm" @click="openAddModal = false">
                            Batal
                        </x-button>
                        <x-button type="submit" variant="primary" size="sm">
                            Simpan Aset
                        </x-button>
                    </div>
                </form>
            </div>
        </div>


        <!-- MODAL 3: Import Excel (.xlsx / .csv) -->
        <div x-show="openExcelModal" x-cloak
            class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.away="openExcelModal = false"
                class="bg-white dark:bg-gray-900 w-full max-w-2xl rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
                    <div>
                        <h3 class="font-bold text-base text-gray-900 dark:text-white flex items-center gap-2">
                            <iconify-icon icon="lucide:file-spreadsheet" class="text-xl text-purple-600" aria-hidden="true"></iconify-icon>
                            <span>Import Berkas Excel / CSV</span>
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Unggah berkas spreadsheet dengan format kolom standar</p>
                    </div>
                    <button type="button" @click="openExcelModal = false" class="text-gray-400 hover:text-gray-600">
                        <iconify-icon icon="lucide:x" class="text-xl" aria-hidden="true"></iconify-icon>
                    </button>
                </div>

                <div
                    class="bg-purple-50 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-800 rounded-2xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                    <div>
                        <p class="font-bold text-purple-900 dark:text-purple-300">Gunakan Template Resmi PuTI</p>
                        <p class="text-purple-700 dark:text-purple-400 mt-0.5">Mendukung aset fisik & lisensi digital
                            (tanggal pembaruan, URL akses, dan penerima hak akses).</p>
                    </div>
                    <x-button :href="route('inventory.template')" variant="primary" size="md" icon="download" class="shrink-0">
                        Unduh Template CSV
                    </x-button>
                </div>

                <form action="{{ route('inventory.import') }}" method="POST" enctype="multipart/form-data"
                    class="space-y-4 text-xs">
                    @csrf
                    <div
                        class="border-2 border-dashed border-gray-300 dark:border-gray-700 rounded-2xl p-8 text-center hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                        <iconify-icon icon="lucide:upload-cloud" class="text-[40px] text-gray-400 mx-auto mb-2" aria-hidden="true"></iconify-icon>
                        <p class="font-semibold text-gray-700 dark:text-gray-300">Pilih berkas Excel (.xlsx) atau (.csv)
                        </p>
                        <p class="text-[11px] text-gray-400 mt-1">Maksimal 10 MB per file</p>
                        <input type="file" name="file" required accept=".xlsx,.csv,.txt"
                            class="mt-4 text-xs file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100">
                    </div>

                    <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-2">
                        <x-button type="button" variant="secondary" size="sm" @click="openExcelModal = false">
                            Batal
                        </x-button>
                        <x-button type="submit" variant="primary" size="sm" icon="check">
                            Mulai Impor File
                        </x-button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.SimassRealtime) return;

            let inventoryRefreshTimer = null;
            const liveBadge = document.getElementById('inventoryIndexLiveBadge');

            function refreshInventoryList() {
                clearTimeout(inventoryRefreshTimer);
                inventoryRefreshTimer = setTimeout(() => {
                    fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(res => res.ok ? res.text() : null)
                        .then(html => {
                            if (!html) return;
                            const doc = new DOMParser().parseFromString(html, 'text/html');
                            ['[data-inventory-stats]', '[data-inventory-table-card]'].forEach((selector) => {
                                const nextEl = doc.querySelector(selector);
                                const currEl = document.querySelector(selector);
                                if (nextEl && currEl) {
                                    currEl.innerHTML = nextEl.innerHTML;
                                }
                            });
                            if (window.createIcons) window.createIcons();
                        })
                        .catch(() => {});
                }, 300);
            }

            window.SimassRealtime.subscribeInventory({
                onConnectionChange(connected) {
                    if (liveBadge) liveBadge.classList.toggle('hidden', !connected);
                },
                onItemUpdated(e) {
                    const labels = {
                        created: 'ditambahkan',
                        updated: 'diperbarui',
                        deleted: 'dihapus',
                    };
                    if (typeof window.showToast === 'function' && e?.asset_code) {
                        const actionText = labels[e.action] || 'diperbarui';
                        const detail = e.action === 'deleted'
                            ? ''
                            : ` (${e.status_label || e.status} • ${e.condition_label || e.condition})`;
                        window.showToast(`Aset ${e.asset_code} ${actionText}${detail}`, 'info', 4000);
                    }
                    refreshInventoryList();
                },
            });
        });
    </script>
    @endpush
@endsection
