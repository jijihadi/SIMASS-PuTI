@extends('layouts.app-layout')

@section('title', request()->routeIs('inventory.*') ? 'Kategori & Data Master — Inventaris PuTI' : 'Data Master — Admin Console')

@section('content')
    <div class="space-y-6" x-data="{
        tab: '{{ request()->query('tab', request()->routeIs('inventory.*') ? 'inventory-categories' : 'units') }}',
        unitModal: false,
        editUnitModal: false,
        editUnitData: { id: null, name: '', code: '' },
        locationModal: false,
        editLocationModal: false,
        editLocationData: { id: null, type: 'building', name: '', parent_id: '', code: '' },
        serviceModal: false,
        editServiceModal: false,
        editServiceData: { id: null, category: '', name: '', description: '', icon: '', authority: 'local', default_unit_id: '', preferred_pic_id: '', default_team_size: 1, sla_resolution_hours: 24, sort_order: 0, is_active: true },
        bulkImportModal: false,
        bulkImportMeta: { resource: '', title: '', columns: '', actionUrl: '', templateUrl: '' },
        selected: {
            'units': [],
            'locations': [],
            'services': [],
            'inventory-categories': [],
            'inventory-types': [],
            'inventory-statuses': [],
            'inventory-conditions': [],
        },
        allIds: {
            'units': {{ Js::from($units->pluck('id')->all()) }},
            'locations': {{ Js::from($locations->pluck('id')->all()) }},
            'services': {{ Js::from($services->pluck('id')->all()) }},
            'inventory-categories': {{ Js::from($inventoryCategories->pluck('id')->all()) }},
            'inventory-types': {{ Js::from($inventoryTypes->pluck('id')->all()) }},
            'inventory-statuses': {{ Js::from($inventoryStatuses->pluck('id')->all()) }},
            'inventory-conditions': {{ Js::from($inventoryConditions->pluck('id')->all()) }},
        },
        openBulkImport(resource, title, columns, actionUrl, templateUrl) {
            this.bulkImportMeta = { resource, title, columns, actionUrl, templateUrl };
            this.bulkImportModal = true;
        },
        categoryModal: false,
        editCategoryModal: false,
        editCategoryData: { id: null, name: '', code: '', description: '', is_active: true },
        typeModal: false,
        editTypeModal: false,
        editTypeData: { id: null, name: '', code: '', description: '', is_active: true },
        statusModal: false,
        editStatusModal: false,
        editStatusData: { id: null, name: '', code: '', color: 'gray', is_active: true },
        conditionModal: false,
        editConditionModal: false,
        editConditionData: { id: null, name: '', code: '', color: 'gray', is_active: true },
        masterQuery: '',
        tabKeys: ['units', 'locations', 'services', 'inventory-categories', 'inventory-types', 'inventory-statuses', 'inventory-conditions'],
        tabMatches: {
            'units': null,
            'locations': null,
            'services': null,
            'inventory-categories': null,
            'inventory-types': null,
            'inventory-statuses': null,
            'inventory-conditions': null,
        },
        totalSearchMatches: null,
        activateTab(name) {
            this.tab = name;
            if (typeof switchTab === 'function') {
                switchTab(name);
            }
        },
        filterMasterRows(rawTerm = null, allowAutoJump = false) {
            if (rawTerm !== null) {
                this.masterQuery = String(rawTerm);
            }
            const q = this.masterQuery.trim().toLowerCase();
            let total = 0;
            let firstMatchingTab = null;

            this.tabKeys.forEach((key) => {
                const pane = document.getElementById('pane-tab-' + key);
                if (!pane) return;
                let matched = 0;
                pane.querySelectorAll('tbody tr').forEach((row) => {
                    if (row.querySelector('td[colspan]')) return;
                    const isMatch = !q || (row.textContent || '').toLowerCase().includes(q);
                    row.style.display = isMatch ? '' : 'none';
                    if (isMatch) matched++;
                });
                this.tabMatches[key] = q ? matched : null;
                if (q) {
                    total += matched;
                    if (matched > 0 && !firstMatchingTab) {
                        firstMatchingTab = key;
                    }
                }
            });

            this.totalSearchMatches = q ? total : null;

            if (allowAutoJump && q && (this.tabMatches[this.tab] ?? 0) === 0 && firstMatchingTab) {
                this.activateTab(firstMatchingTab);
            }
        },
        clearMasterSearch() {
            this.masterQuery = '';
            window.dispatchEvent(new CustomEvent('expand-search:reset'));
            this.filterMasterRows('', false);
        },
    }"
    @expand-search:change="filterMasterRows($event.detail?.value ?? '', true)"
    id="masterDataTabs">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">{{ request()->routeIs('inventory.*') ? 'Kategori & Data Master Aset' : 'Data Master & SLA' }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ request()->routeIs('inventory.*') ? 'Kelola kategori inventaris, tipe, status, kondisi, serta data lokasi kampus untuk modul Inventaris PuTI.' : 'Kelola data unit kerja, lokasi kampus, target SLA layanan PuTI, serta kategori, tipe, status, dan kondisi inventaris.' }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-expand-search name="master_search" value="" trigger-label="Cari Data Master" align="right" placeholder="Cari di semua tab Data Master..." />
                <x-button variant="secondary" size="sm" icon="arrow-left" href="{{ request()->routeIs('inventory.*') ? route('inventory.index') : route('admin.dashboard') }}">
                    {{ request()->routeIs('inventory.*') ? 'Kembali ke Inventaris' : 'Kembali ke Dashboard' }}
                </x-button>
            </div>
        </div>

        {{-- Tabs --}}
        @php
            $masterTabItems = [
                ['key' => 'units', 'label' => 'Unit & Divisi', 'count' => $units->count()],
                ['key' => 'locations', 'label' => 'Lokasi Kampus', 'count' => $locations->count()],
                ['key' => 'services', 'label' => 'Katalog Layanan & SLA', 'count' => $services->count()],
                ['key' => 'inventory-categories', 'label' => 'Kategori Inventaris', 'count' => $inventoryCategories->count()],
                ['key' => 'inventory-types', 'label' => 'Tipe Aset', 'count' => $inventoryTypes->count()],
                ['key' => 'inventory-statuses', 'label' => 'Status Aset', 'count' => $inventoryStatuses->count()],
                ['key' => 'inventory-conditions', 'label' => 'Kondisi Aset', 'count' => $inventoryConditions->count()],
            ];
        @endphp
        <div class="flex items-center gap-4 border-b border-gray-200 dark:border-gray-800 text-xs font-bold overflow-x-auto no-scrollbar">
            @foreach ($masterTabItems as $mt)
                <button type="button" @click="activateTab(@js($mt['key']))" id="btn-tab-{{ $mt['key'] }}"
                    :class="[
                        tab === @js($mt['key']) ? 'border-telkom-600 text-telkom-700 dark:border-telkom-500 dark:text-telkom-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300',
                        masterQuery.trim() !== '' && (tabMatches[@js($mt['key'])] ?? 0) === 0 ? 'opacity-45' : ''
                    ]"
                    class="pb-3 border-b-2 transition shrink-0 inline-flex items-center gap-1.5">
                    <span>{{ $mt['label'] }}</span>
                    <template x-if="masterQuery.trim() !== '' && tabMatches[@js($mt['key'])] !== null">
                        <span :class="tabMatches[@js($mt['key'])] > 0 ? 'bg-telkom-100 text-telkom-700 dark:bg-telkom-950/60 dark:text-telkom-300' : 'bg-gray-100 text-gray-400 dark:bg-gray-800'"
                            class="px-1.5 py-0.5 rounded-md text-[10px] font-bold"
                            x-text="tabMatches[@js($mt['key'])] + '/{{ $mt['count'] }}'"></span>
                    </template>
                    <template x-if="masterQuery.trim() === ''">
                        <span class="text-gray-400 dark:text-gray-500">({{ $mt['count'] }})</span>
                    </template>
                </button>
            @endforeach
        </div>

        {{-- Cross-Tab Search Status Banner --}}
        <div x-show="masterQuery.trim() !== ''" x-cloak
            class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 rounded-2xl border text-xs"
            :class="totalSearchMatches > 0 ? 'bg-blue-50/70 dark:bg-blue-950/30 border-blue-200 dark:border-blue-900 text-blue-800 dark:text-blue-200' : 'bg-amber-50/80 dark:bg-amber-950/30 border-amber-200 dark:border-amber-900 text-amber-800 dark:text-amber-200'">
            <div class="flex items-center gap-2">
                <iconify-icon icon="lucide:search" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
                <span x-show="totalSearchMatches > 0">
                    Ditemukan <strong x-text="totalSearchMatches"></strong> data cocok untuk "<strong x-text="masterQuery.trim()"></strong>" di seluruh tab Data Master
                    <span x-show="(tabMatches[tab] ?? 0) === 0"> — tab ini tidak memiliki hasil, pilih tab yang disorot di atas.</span>
                </span>
                <span x-show="totalSearchMatches === 0">
                    Tidak ada data cocok untuk "<strong x-text="masterQuery.trim()"></strong>" di seluruh tab Data Master.
                </span>
            </div>
            <button type="button" @click="clearMasterSearch()"
                class="font-semibold underline hover:opacity-80 transition">
                Reset Pencarian
            </button>
        </div>

        {{-- TAB 1: UNITS --}}
        <div x-show="tab === 'units'" id="pane-tab-units" class="space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-3">
                <h3 class="font-bold text-sm text-gray-900 dark:text-white">Daftar Unit & Divisi Kerja</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <x-button variant="secondary" size="sm" icon="download" href="{{ route('admin.master-data.template', 'units') }}">Template CSV</x-button>
                    <x-button type="button" variant="secondary" size="sm" icon="upload"
                        @click="openBulkImport('units', 'Unit & Divisi Kerja', 'name, code', {{ Js::from(route('admin.master-data.import-csv', 'units')) }}, {{ Js::from(route('admin.master-data.template', 'units')) }})">
                        Import CSV
                    </x-button>
                    <x-button type="button" variant="primary" size="sm" icon="plus" @click="unitModal = true">Tambah Unit</x-button>
                </div>
            </div>

            @include('pages.admin.master-data._bulk-bar', ['resource' => 'units', 'label' => 'unit kerja', 'hasActive' => false])

            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 font-bold uppercase border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="px-4 py-3.5 w-10">
                                <input type="checkbox" aria-label="Pilih semua unit"
                                    :checked="allIds['units'].length > 0 && selected['units'].length === allIds['units'].length"
                                    @change="selected['units'] = $event.target.checked ? [...allIds['units']] : []"
                                    class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                            </th>
                            <th class="px-5 py-3.5">Nama Unit</th>
                            <th class="px-5 py-3.5">Kode</th>
                            <th class="px-5 py-3.5">Jumlah Akun</th>
                            <th class="px-5 py-3.5 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($units as $u)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-850 transition-colors">
                                <td class="px-4 py-3.5">
                                    <input type="checkbox" value="{{ $u->id }}" x-model.number="selected['units']"
                                        aria-label="Pilih unit {{ $u->name }}"
                                        class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                                </td>
                                <td class="px-5 py-3.5 font-bold text-gray-900 dark:text-white">{{ $u->name }}</td>
                                <td class="px-5 py-3.5"><code>{{ $u->code ?? '-' }}</code></td>
                                <td class="px-5 py-3.5">{{ $u->users_count }} pengguna</td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <x-button type="button" variant="table-blue" icon="edit-3"
                                        @click="editUnitData = {{ Js::from(['id' => $u->id, 'name' => $u->name, 'code' => $u->code ?? '']) }}; editUnitModal = true"
                                        class="mr-2">
                                        Edit
                                    </x-button>
                                    <x-button type="button" variant="table-danger" icon="trash-2"
                                        onclick="confirmDelete({{ Js::from(route('admin.units.destroy', $u)) }}, {{ Js::from('unit ' . $u->name) }})">
                                        Hapus
                                    </x-button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">Belum ada unit kerja terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 2: LOCATIONS --}}
        <div x-cloak x-show="tab === 'locations'" id="pane-tab-locations" class="space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-3">
                <h3 class="font-bold text-sm text-gray-900 dark:text-white">Hierarki Lokasi Kampus</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <x-button variant="secondary" size="sm" icon="download" href="{{ route('admin.master-data.template', 'locations') }}">Template CSV</x-button>
                    <x-button type="button" variant="secondary" size="sm" icon="upload"
                        @click="openBulkImport('locations', 'Lokasi Kampus', 'type (building/floor/room), name, code, parent_code', {{ Js::from(route('admin.master-data.import-csv', 'locations')) }}, {{ Js::from(route('admin.master-data.template', 'locations')) }})">
                        Import CSV
                    </x-button>
                    <x-button type="button" variant="primary" size="sm" icon="plus" @click="locationModal = true">Tambah Lokasi</x-button>
                </div>
            </div>

            @include('pages.admin.master-data._bulk-bar', ['resource' => 'locations', 'label' => 'lokasi kampus', 'hasActive' => false])

            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 font-bold uppercase border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="px-4 py-3.5 w-10">
                                <input type="checkbox" aria-label="Pilih semua lokasi"
                                    :checked="allIds['locations'].length > 0 && selected['locations'].length === allIds['locations'].length"
                                    @change="selected['locations'] = $event.target.checked ? [...allIds['locations']] : []"
                                    class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                            </th>
                            <th class="px-5 py-3.5">Tipe</th>
                            <th class="px-5 py-3.5">Nama Lokasi</th>
                            <th class="px-5 py-3.5">Induk</th>
                            <th class="px-5 py-3.5">Kode</th>
                            <th class="px-5 py-3.5 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($locations as $l)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-850 transition-colors">
                                <td class="px-4 py-3.5">
                                    <input type="checkbox" value="{{ $l->id }}" x-model.number="selected['locations']"
                                        aria-label="Pilih lokasi {{ $l->name }}"
                                        class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase {{ $l->type === 'building' ? 'bg-blue-50 text-blue-700' : ($l->type === 'floor' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700') }}">
                                        {{ $l->type }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-gray-900 dark:text-white">{{ $l->name }}</td>
                                <td class="px-5 py-3.5">{{ $l->parent?->name ?? '-' }}</td>
                                <td class="px-5 py-3.5"><code>{{ $l->code ?? '-' }}</code></td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <x-button type="button" variant="table-blue" icon="edit-3"
                                        @click="editLocationData = {{ Js::from(['id' => $l->id, 'type' => $l->type, 'name' => $l->name, 'parent_id' => $l->parent_id ?? '', 'code' => $l->code ?? '']) }}; editLocationModal = true"
                                        class="mr-2">
                                        Edit
                                    </x-button>
                                    <x-button type="button" variant="table-danger" icon="trash-2"
                                        onclick="confirmDelete({{ Js::from(route('admin.locations.destroy', $l)) }}, {{ Js::from('lokasi ' . $l->name) }})">
                                        Hapus
                                    </x-button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-gray-400">Belum ada lokasi kampus terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 3: SERVICES & SLA --}}
        <div x-cloak x-show="tab === 'services'" id="pane-tab-services" class="space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-3">
                <h3 class="font-bold text-sm text-gray-900 dark:text-white">Katalog Layanan & Target Resolusi SLA</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <x-button variant="secondary" size="sm" icon="download" href="{{ route('admin.services.template') }}">
                        Template CSV
                    </x-button>
                    <x-button type="button" variant="secondary" size="sm" icon="upload"
                        @click="openBulkImport('services', 'Katalog Layanan & SLA', 'category, name, sla_resolution_hours, authority, icon, description, is_active, sort_order, default_unit_code, preferred_pic_username, default_team_size', {{ Js::from(route('admin.services.import-csv')) }}, {{ Js::from(route('admin.services.template')) }})">
                        Import CSV
                    </x-button>
                    <x-button type="button" variant="primary" size="sm" icon="plus" @click="serviceModal = true">
                        Tambah Layanan
                    </x-button>
                </div>
            </div>

            @include('pages.admin.master-data._bulk-bar', ['resource' => 'services', 'label' => 'layanan', 'hasActive' => true])

            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 font-bold uppercase border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="px-4 py-3.5 w-10">
                                <input type="checkbox" aria-label="Pilih semua layanan"
                                    :checked="allIds['services'].length > 0 && selected['services'].length === allIds['services'].length"
                                    @change="selected['services'] = $event.target.checked ? [...allIds['services']] : []"
                                    class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                            </th>
                            <th class="px-5 py-3.5">Kategori</th>
                            <th class="px-5 py-3.5">Layanan</th>
                            <th class="px-5 py-3.5">Routing Tim</th>
                            <th class="px-5 py-3.5">Target SLA</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($services as $s)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-850 transition-colors">
                                <td class="px-4 py-3.5">
                                    <input type="checkbox" value="{{ $s->id }}" x-model.number="selected['services']"
                                        aria-label="Pilih layanan {{ $s->name }}"
                                        class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-gray-700 dark:text-gray-300">{{ $s->category }}</td>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-gray-900 dark:text-white">{{ $s->name }}</p>
                                    @if ($s->description)
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-1">{{ $s->description }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center gap-1">
                                        @if ($s->defaultUnit)
                                            <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 font-semibold">{{ $s->defaultUnit->name }}</span>
                                        @else
                                            <span class="text-gray-400">Semua Unit</span>
                                        @endif
                                        @if ((int) ($s->default_team_size ?? 1) > 1)
                                            <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300 font-semibold">Tim {{ $s->default_team_size }}</span>
                                        @endif
                                    </div>
                                    @if ($s->preferredPic)
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">PIC: {{ $s->preferredPic->name }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-semibold">{{ $s->sla_resolution_hours }} Jam</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $s->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                        {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <x-button type="button" variant="table-blue" icon="edit-3"
                                        @click="editServiceData = {{ Js::from(['id' => $s->id, 'category' => $s->category, 'name' => $s->name, 'description' => $s->description ?? '', 'icon' => $s->icon ?? '', 'authority' => $s->authority ?: 'local', 'default_unit_id' => $s->default_unit_id ? (string) $s->default_unit_id : '', 'preferred_pic_id' => $s->preferred_pic_id ? (string) $s->preferred_pic_id : '', 'default_team_size' => (int) ($s->default_team_size ?? 1), 'sla_resolution_hours' => $s->sla_resolution_hours, 'sort_order' => (int) ($s->sort_order ?? 0), 'is_active' => (bool) $s->is_active]) }}; editServiceModal = true"
                                        class="mr-2">
                                        Edit
                                    </x-button>
                                    <x-button type="button" variant="table-danger" icon="trash-2"
                                        onclick="confirmDelete({{ Js::from(route('admin.services.destroy', $s)) }}, {{ Js::from('layanan ' . $s->name) }})">
                                        Hapus
                                    </x-button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-gray-400">Belum ada katalog layanan terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 4: INVENTORY CATEGORIES --}}
        <div x-show="tab === 'inventory-categories'" id="pane-tab-inventory-categories" class="space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-3">
                <h3 class="font-bold text-sm text-gray-900 dark:text-white">Daftar Kategori Inventaris</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <x-button variant="secondary" size="sm" icon="download" href="{{ route('admin.master-data.template', 'inventory-categories') }}">Template CSV</x-button>
                    <x-button type="button" variant="secondary" size="sm" icon="upload"
                        @click="openBulkImport('inventory-categories', 'Kategori Inventaris', 'name, code, description, is_active', {{ Js::from(route('admin.master-data.import-csv', 'inventory-categories')) }}, {{ Js::from(route('admin.master-data.template', 'inventory-categories')) }})">
                        Import CSV
                    </x-button>
                    <x-button type="button" variant="primary" size="sm" icon="plus" @click="categoryModal = true">Tambah Kategori</x-button>
                </div>
            </div>

            @include('pages.admin.master-data._bulk-bar', ['resource' => 'inventory-categories', 'label' => 'kategori inventaris', 'hasActive' => true])

            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 font-bold uppercase border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="px-4 py-3.5 w-10">
                                <input type="checkbox" aria-label="Pilih semua kategori inventaris"
                                    :checked="allIds['inventory-categories'].length > 0 && selected['inventory-categories'].length === allIds['inventory-categories'].length"
                                    @change="selected['inventory-categories'] = $event.target.checked ? [...allIds['inventory-categories']] : []"
                                    class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                            </th>
                            <th class="px-5 py-3.5">Nama Kategori</th>
                            <th class="px-5 py-3.5">Kode</th>
                            <th class="px-5 py-3.5">Deskripsi</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Jumlah Aset</th>
                            <th class="px-5 py-3.5 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($inventoryCategories as $cat)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-850 transition-colors">
                                <td class="px-4 py-3.5">
                                    <input type="checkbox" value="{{ $cat->id }}" x-model.number="selected['inventory-categories']"
                                        aria-label="Pilih kategori {{ $cat->name }}"
                                        class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                                </td>
                                <td class="px-5 py-3.5 font-bold text-gray-900 dark:text-white">{{ $cat->name }}</td>
                                <td class="px-5 py-3.5 font-mono">{{ $cat->code ?? '-' }}</td>
                                <td class="px-5 py-3.5">{{ $cat->description ?? '-' }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $cat->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                        {{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-purple-600">{{ $cat->items_count }}</td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <x-button type="button" variant="table-blue" icon="edit-3"
                                        @click="editCategoryData = {{ Js::from(['id' => $cat->id, 'name' => $cat->name, 'code' => $cat->code ?? '', 'description' => $cat->description ?? '', 'is_active' => (bool) $cat->is_active]) }}; editCategoryModal = true"
                                        class="mr-2">
                                        Edit
                                    </x-button>
                                    <form action="{{ route('admin.inventory-categories.destroy', $cat) }}" method="POST" class="inline"
                                        data-confirm-title="Kategori {{ $cat->name }} akan dihapus"
                                        data-confirm="Kategori yang telah dihapus akan hilang dari daftar dan tidak akan bisa dikembalikan."
                                        data-confirm-button="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="table-danger" icon="trash-2">Hapus</x-button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">Belum ada kategori inventaris.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 5: INVENTORY TYPES --}}
        <div x-show="tab === 'inventory-types'" id="pane-tab-inventory-types" class="space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-3">
                <h3 class="font-bold text-sm text-gray-900 dark:text-white">Daftar Tipe Aset Inventaris</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <x-button variant="secondary" size="sm" icon="download" href="{{ route('admin.master-data.template', 'inventory-types') }}">Template CSV</x-button>
                    <x-button type="button" variant="secondary" size="sm" icon="upload"
                        @click="openBulkImport('inventory-types', 'Tipe Aset Inventaris', 'name, code, description, is_active', {{ Js::from(route('admin.master-data.import-csv', 'inventory-types')) }}, {{ Js::from(route('admin.master-data.template', 'inventory-types')) }})">
                        Import CSV
                    </x-button>
                    <x-button type="button" variant="primary" size="sm" icon="plus" @click="typeModal = true">Tambah Tipe</x-button>
                </div>
            </div>

            @include('pages.admin.master-data._bulk-bar', ['resource' => 'inventory-types', 'label' => 'tipe aset', 'hasActive' => true])

            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 font-bold uppercase border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="px-4 py-3.5 w-10">
                                <input type="checkbox" aria-label="Pilih semua tipe aset"
                                    :checked="allIds['inventory-types'].length > 0 && selected['inventory-types'].length === allIds['inventory-types'].length"
                                    @change="selected['inventory-types'] = $event.target.checked ? [...allIds['inventory-types']] : []"
                                    class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                            </th>
                            <th class="px-5 py-3.5">Nama Tipe</th>
                            <th class="px-5 py-3.5">Kode (Slug)</th>
                            <th class="px-5 py-3.5">Deskripsi</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Jumlah Aset</th>
                            <th class="px-5 py-3.5 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($inventoryTypes as $type)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-850 transition-colors">
                                <td class="px-4 py-3.5">
                                    <input type="checkbox" value="{{ $type->id }}" x-model.number="selected['inventory-types']"
                                        aria-label="Pilih tipe {{ $type->name }}"
                                        class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                                </td>
                                <td class="px-5 py-3.5 font-bold text-gray-900 dark:text-white">{{ $type->name }}</td>
                                <td class="px-5 py-3.5 font-mono"><code>{{ $type->code }}</code></td>
                                <td class="px-5 py-3.5">{{ $type->description ?? '-' }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $type->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                        {{ $type->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-purple-600">{{ $type->items_count }}</td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <x-button type="button" variant="table-blue" icon="edit-3"
                                        @click="editTypeData = {{ Js::from(['id' => $type->id, 'name' => $type->name, 'code' => $type->code, 'description' => $type->description ?? '', 'is_active' => (bool) $type->is_active]) }}; editTypeModal = true"
                                        class="mr-2">
                                        Edit
                                    </x-button>
                                    <form action="{{ route('admin.inventory-types.destroy', $type) }}" method="POST" class="inline"
                                        data-confirm-title="Tipe {{ $type->name }} akan dihapus"
                                        data-confirm="Tipe inventaris yang telah dihapus akan hilang dari daftar dan tidak akan bisa dikembalikan."
                                        data-confirm-button="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="table-danger" icon="trash-2">Hapus</x-button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">Belum ada tipe inventaris.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 6: INVENTORY STATUSES --}}
        <div x-show="tab === 'inventory-statuses'" id="pane-tab-inventory-statuses" class="space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-3">
                <h3 class="font-bold text-sm text-gray-900 dark:text-white">Daftar Status Aset Inventaris</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <x-button variant="secondary" size="sm" icon="download" href="{{ route('admin.master-data.template', 'inventory-statuses') }}">Template CSV</x-button>
                    <x-button type="button" variant="secondary" size="sm" icon="upload"
                        @click="openBulkImport('inventory-statuses', 'Status Aset Inventaris', 'name, code, color, is_active', {{ Js::from(route('admin.master-data.import-csv', 'inventory-statuses')) }}, {{ Js::from(route('admin.master-data.template', 'inventory-statuses')) }})">
                        Import CSV
                    </x-button>
                    <x-button type="button" variant="primary" size="sm" icon="plus" @click="statusModal = true">Tambah Status</x-button>
                </div>
            </div>

            @include('pages.admin.master-data._bulk-bar', ['resource' => 'inventory-statuses', 'label' => 'status aset', 'hasActive' => true])

            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 font-bold uppercase border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="px-4 py-3.5 w-10">
                                <input type="checkbox" aria-label="Pilih semua status aset"
                                    :checked="allIds['inventory-statuses'].length > 0 && selected['inventory-statuses'].length === allIds['inventory-statuses'].length"
                                    @change="selected['inventory-statuses'] = $event.target.checked ? [...allIds['inventory-statuses']] : []"
                                    class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                            </th>
                            <th class="px-5 py-3.5">Nama Status</th>
                            <th class="px-5 py-3.5">Kode (Slug)</th>
                            <th class="px-5 py-3.5">Warna Aksen</th>
                            <th class="px-5 py-3.5">Status Aktif</th>
                            <th class="px-5 py-3.5">Jumlah Aset</th>
                            <th class="px-5 py-3.5 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($inventoryStatuses as $st)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-850 transition-colors">
                                <td class="px-4 py-3.5">
                                    <input type="checkbox" value="{{ $st->id }}" x-model.number="selected['inventory-statuses']"
                                        aria-label="Pilih status {{ $st->name }}"
                                        class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                                </td>
                                <td class="px-5 py-3.5 font-bold text-gray-900 dark:text-white">{{ $st->name }}</td>
                                <td class="px-5 py-3.5 font-mono"><code>{{ $st->code }}</code></td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold border text-[11px] bg-{{ $st->color }}-50 text-{{ $st->color }}-700 border-{{ $st->color }}-200">
                                        {{ $st->color }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $st->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                        {{ $st->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-purple-600">{{ $st->items_count }}</td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <x-button type="button" variant="table-blue" icon="edit-3"
                                        @click="editStatusData = {{ Js::from(['id' => $st->id, 'name' => $st->name, 'code' => $st->code, 'color' => $st->color, 'is_active' => (bool) $st->is_active]) }}; editStatusModal = true"
                                        class="mr-2">
                                        Edit
                                    </x-button>
                                    <form action="{{ route('admin.inventory-statuses.destroy', $st) }}" method="POST" class="inline"
                                        data-confirm-title="Status {{ $st->name }} akan dihapus"
                                        data-confirm="Status inventaris yang telah dihapus akan hilang dari daftar dan tidak akan bisa dikembalikan."
                                        data-confirm-button="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="table-danger" icon="trash-2">Hapus</x-button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">Belum ada status inventaris.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 7: INVENTORY CONDITIONS --}}
        <div x-show="tab === 'inventory-conditions'" id="pane-tab-inventory-conditions" class="space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-3">
                <h3 class="font-bold text-sm text-gray-900 dark:text-white">Daftar Kondisi Fisik Inventaris</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <x-button variant="secondary" size="sm" icon="download" href="{{ route('admin.master-data.template', 'inventory-conditions') }}">Template CSV</x-button>
                    <x-button type="button" variant="secondary" size="sm" icon="upload"
                        @click="openBulkImport('inventory-conditions', 'Kondisi Fisik Inventaris', 'name, code, color, is_active', {{ Js::from(route('admin.master-data.import-csv', 'inventory-conditions')) }}, {{ Js::from(route('admin.master-data.template', 'inventory-conditions')) }})">
                        Import CSV
                    </x-button>
                    <x-button type="button" variant="primary" size="sm" icon="plus" @click="conditionModal = true">Tambah Kondisi</x-button>
                </div>
            </div>

            @include('pages.admin.master-data._bulk-bar', ['resource' => 'inventory-conditions', 'label' => 'kondisi aset', 'hasActive' => true])

            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 font-bold uppercase border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="px-4 py-3.5 w-10">
                                <input type="checkbox" aria-label="Pilih semua kondisi aset"
                                    :checked="allIds['inventory-conditions'].length > 0 && selected['inventory-conditions'].length === allIds['inventory-conditions'].length"
                                    @change="selected['inventory-conditions'] = $event.target.checked ? [...allIds['inventory-conditions']] : []"
                                    class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                            </th>
                            <th class="px-5 py-3.5">Nama Kondisi</th>
                            <th class="px-5 py-3.5">Kode (Slug)</th>
                            <th class="px-5 py-3.5">Warna Aksen</th>
                            <th class="px-5 py-3.5">Status Aktif</th>
                            <th class="px-5 py-3.5">Jumlah Aset</th>
                            <th class="px-5 py-3.5 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($inventoryConditions as $cd)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-850 transition-colors">
                                <td class="px-4 py-3.5">
                                    <input type="checkbox" value="{{ $cd->id }}" x-model.number="selected['inventory-conditions']"
                                        aria-label="Pilih kondisi {{ $cd->name }}"
                                        class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                                </td>
                                <td class="px-5 py-3.5 font-bold text-gray-900 dark:text-white">{{ $cd->name }}</td>
                                <td class="px-5 py-3.5 font-mono"><code>{{ $cd->code }}</code></td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold border text-[11px] bg-{{ $cd->color }}-50 text-{{ $cd->color }}-700 border-{{ $cd->color }}-200">
                                        {{ $cd->color }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $cd->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                        {{ $cd->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-purple-600">{{ $cd->items_count }}</td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <x-button type="button" variant="table-blue" icon="edit-3"
                                        @click="editConditionData = {{ Js::from(['id' => $cd->id, 'name' => $cd->name, 'code' => $cd->code, 'color' => $cd->color, 'is_active' => (bool) $cd->is_active]) }}; editConditionModal = true"
                                        class="mr-2">
                                        Edit
                                    </x-button>
                                    <form action="{{ route('admin.inventory-conditions.destroy', $cd) }}" method="POST" class="inline"
                                        data-confirm-title="Kondisi {{ $cd->name }} akan dihapus"
                                        data-confirm="Kondisi inventaris yang telah dihapus akan hilang dari daftar dan tidak akan bisa dikembalikan."
                                        data-confirm-button="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="table-danger" icon="trash-2">Hapus</x-button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">Belum ada kondisi inventaris.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ================= MODALS TAMBAH & EDIT ================= --}}

        {{-- 1. Modal Tambah Unit --}}
        <div x-show="unitModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="unitModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Tambah Unit Kerja Baru</h3>
                <form action="{{ route('admin.units.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Unit *</label>
                        <input type="text" name="name" required placeholder="Contoh: PuTI Surabaya"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode Unit</label>
                        <input type="text" name="code" placeholder="Contoh: PUTI"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="unitModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Unit</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 1b. Modal Edit Unit --}}
        <div x-show="editUnitModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="editUnitModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Edit Unit Kerja</h3>
                <form :action="'{{ url('admin/units') }}/' + editUnitData.id" method="POST" class="space-y-3 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Unit *</label>
                        <input type="text" name="name" x-model="editUnitData.name" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode Unit</label>
                        <input type="text" name="code" x-model="editUnitData.code"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="editUnitModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 2. Modal Tambah Lokasi --}}
        <div x-show="locationModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="locationModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Tambah Lokasi Kampus</h3>
                <form action="{{ route('admin.locations.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Tipe Lokasi *</label>
                        <select name="type" required class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                            <option value="building">Gedung (Building)</option>
                            <option value="floor">Lantai (Floor)</option>
                            <option value="room">Ruangan / Lab (Room)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Lokasi *</label>
                        <input type="text" name="name" required placeholder="Contoh: Gedung Kuliah Bersama (GKB)"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Lokasi Induk (Opsional)</label>
                        <select name="parent_id" class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                            <option value="">-- Tidak ada induk (Tingkat Gedung) --</option>
                            @foreach ($locations as $pl)
                                <option value="{{ $pl->id }}">{{ $pl->name }} ({{ $pl->type }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode Lokasi</label>
                        <input type="text" name="code" placeholder="Contoh: GKB"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="locationModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Lokasi</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 2b. Modal Edit Lokasi --}}
        <div x-show="editLocationModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="editLocationModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Edit Lokasi Kampus</h3>
                <form :action="'{{ url('admin/locations') }}/' + editLocationData.id" method="POST" class="space-y-3 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Tipe Lokasi *</label>
                        <select name="type" x-model="editLocationData.type" required class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                            <option value="building">Gedung (Building)</option>
                            <option value="floor">Lantai (Floor)</option>
                            <option value="room">Ruangan / Lab (Room)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Lokasi *</label>
                        <input type="text" name="name" x-model="editLocationData.name" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Lokasi Induk</label>
                        <select name="parent_id" x-model="editLocationData.parent_id" class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                            <option value="">-- Tidak ada induk (Tingkat Gedung) --</option>
                            @foreach ($locations as $pl)
                                <option value="{{ $pl->id }}">{{ $pl->name }} ({{ $pl->type }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode Lokasi</label>
                        <input type="text" name="code" x-model="editLocationData.code"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="editLocationModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 3. Modal Tambah Layanan --}}
        <div x-show="serviceModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="serviceModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4 max-h-[90vh] overflow-y-auto">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Tambah Katalog Layanan PuTI</h3>
                <form action="{{ route('admin.services.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kategori Layanan *</label>
                        <input type="text" name="category" required placeholder="Contoh: Jaringan & Internet"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Layanan *</label>
                        <input type="text" name="name" required placeholder="Contoh: Perbaikan Port LAN Ruangan"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Deskripsi Publik</label>
                        <textarea name="description" rows="2" placeholder="Penjelasan singkat layanan pada halaman publik..."
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Target SLA (Jam) *</label>
                            <input type="number" name="sla_resolution_hours" required value="24" min="1" max="720"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kewenangan</label>
                            <select name="authority" class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                                <option value="local">Lokal PuTI Surabaya</option>
                                <option value="central">Koordinasi Pusat</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Unit Penanggung Jawab</label>
                            <select name="default_unit_id" class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                                <option value="">-- Semua Unit --</option>
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Ukuran Tim Otomatis</label>
                            <input type="number" name="default_team_size" value="1" min="1" max="5"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">PIC Prioritas (Opsional)</label>
                        <select name="preferred_pic_id" class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                            <option value="">-- Otomatis (Least-Busy di Unit) --</option>
                            @foreach ($picCandidates as $pic)
                                <option value="{{ $pic->id }}">{{ $pic->name }}{{ $pic->unit ? ' — ' . $pic->unit->name : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Ikon Lucide</label>
                            <input type="text" name="icon" placeholder="wifi / key-round / monitor"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Urutan</label>
                            <input type="number" name="sort_order" value="0" min="0" max="9999"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="serviceModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Layanan</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 3b. Modal Edit Layanan --}}
        <div x-show="editServiceModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="editServiceModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4 max-h-[90vh] overflow-y-auto">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Edit Layanan & SLA</h3>
                <form :action="'{{ url('admin/services') }}/' + editServiceData.id" method="POST" class="space-y-3 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kategori Layanan *</label>
                        <input type="text" name="category" x-model="editServiceData.category" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Layanan *</label>
                        <input type="text" name="name" x-model="editServiceData.name" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Deskripsi Publik</label>
                        <textarea name="description" rows="2" x-model="editServiceData.description"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Target SLA (Jam) *</label>
                            <input type="number" name="sla_resolution_hours" x-model="editServiceData.sla_resolution_hours" required min="1" max="720"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kewenangan</label>
                            <select name="authority" x-model="editServiceData.authority" class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                                <option value="local">Lokal PuTI Surabaya</option>
                                <option value="central">Koordinasi Pusat</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Unit Penanggung Jawab</label>
                            <select name="default_unit_id" x-model="editServiceData.default_unit_id" class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                                <option value="">-- Semua Unit --</option>
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Ukuran Tim Otomatis</label>
                            <input type="number" name="default_team_size" x-model="editServiceData.default_team_size" min="1" max="5"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">PIC Prioritas (Opsional)</label>
                        <select name="preferred_pic_id" x-model="editServiceData.preferred_pic_id" class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                            <option value="">-- Otomatis (Least-Busy di Unit) --</option>
                            @foreach ($picCandidates as $pic)
                                <option value="{{ $pic->id }}">{{ $pic->name }}{{ $pic->unit ? ' — ' . $pic->unit->name : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Ikon Lucide</label>
                            <input type="text" name="icon" x-model="editServiceData.icon" placeholder="wifi / key-round"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Urutan</label>
                            <input type="number" name="sort_order" x-model="editServiceData.sort_order" min="0" max="9999"
                                class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                        </div>
                    </div>
                    <div class="pt-1">
                        <x-status-toggle name="is_active" id="edit_srv_is_active" x-model="editServiceData.is_active" label="Layanan Aktif" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="editServiceModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 3c. Modal Unified Import CSV Data Master --}}
        <div x-show="bulkImportModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="bulkImportModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">
                    Import CSV <span x-text="bulkImportMeta.title"></span>
                </h3>
                <div class="text-xs text-gray-500 dark:text-gray-400 space-y-1.5 leading-relaxed">
                    <p>Data yang sudah ada dengan kode atau nama yang sama akan diperbarui otomatis (upsert).</p>
                    <p class="text-[11px] bg-gray-50 dark:bg-gray-950 border border-gray-200 dark:border-gray-800 rounded-xl px-3 py-2 font-mono text-gray-700 dark:text-gray-300">
                        Kolom: <span x-text="bulkImportMeta.columns"></span>
                    </p>
                </div>
                <form :action="bulkImportMeta.actionUrl" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Berkas CSV (Maks 2 MB) *</label>
                        <input type="file" name="file" accept=".csv,.txt" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2 text-gray-900 dark:text-white">
                    </div>
                    <div class="flex items-center justify-between pt-2">
                        <a :href="bulkImportMeta.templateUrl" class="text-telkom-600 dark:text-telkom-400 font-semibold hover:underline">
                            Unduh Template CSV
                        </a>
                        <div class="flex items-center gap-2">
                            <x-button type="button" variant="secondary" size="sm" @click="bulkImportModal = false">Batal</x-button>
                            <x-button type="submit" variant="primary" size="sm">Mulai Import</x-button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- 4. Modal Tambah Kategori Inventaris --}}
        <div x-show="categoryModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="categoryModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Tambah Kategori Inventaris Baru</h3>
                <form action="{{ route('admin.inventory-categories.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Kategori *</label>
                        <input type="text" name="name" required placeholder="Contoh: Drone & Robotik"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode Kategori</label>
                        <input type="text" name="code" placeholder="Contoh: ROB"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Deskripsi</label>
                        <textarea name="description" rows="2" placeholder="Keterangan singkat kategori..."
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="categoryModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Kategori</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 4b. Modal Edit Kategori Inventaris --}}
        <div x-show="editCategoryModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="editCategoryModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Edit Kategori Inventaris</h3>
                <form :action="'{{ url('admin/inventory-categories') }}/' + editCategoryData.id" method="POST" class="space-y-3 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Kategori *</label>
                        <input type="text" name="name" x-model="editCategoryData.name" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode Kategori</label>
                        <input type="text" name="code" x-model="editCategoryData.code"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Deskripsi</label>
                        <textarea name="description" x-model="editCategoryData.description" rows="2"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="pt-1">
                        <x-status-toggle name="is_active" id="edit_cat_is_active" x-model="editCategoryData.is_active" label="Kategori Aktif" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="editCategoryModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 5. Modal Tambah Tipe Inventaris --}}
        <div x-show="typeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="typeModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Tambah Tipe Aset Baru</h3>
                <form action="{{ route('admin.inventory-types.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Tipe *</label>
                        <input type="text" name="name" required placeholder="Contoh: Virtual / VM"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode (Slug) *</label>
                        <input type="text" name="code" required placeholder="Contoh: virtual"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Deskripsi</label>
                        <textarea name="description" rows="2" placeholder="Keterangan singkat..."
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="typeModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Tipe</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 5b. Modal Edit Tipe Inventaris --}}
        <div x-show="editTypeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="editTypeModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Edit Tipe Aset</h3>
                <form :action="'{{ url('admin/inventory-types') }}/' + editTypeData.id" method="POST" class="space-y-3 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Tipe *</label>
                        <input type="text" name="name" x-model="editTypeData.name" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode (Slug) *</label>
                        <input type="text" name="code" x-model="editTypeData.code" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Deskripsi</label>
                        <textarea name="description" x-model="editTypeData.description" rows="2"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="pt-1">
                        <x-status-toggle name="is_active" id="edit_type_is_active" x-model="editTypeData.is_active" label="Tipe Aktif" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="editTypeModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 6. Modal Tambah Status Inventaris --}}
        <div x-show="statusModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="statusModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Tambah Status Inventaris</h3>
                <form action="{{ route('admin.inventory-statuses.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Status *</label>
                        <input type="text" name="name" required placeholder="Contoh: Dipinjamkan"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode (Slug) *</label>
                        <input type="text" name="code" required placeholder="Contoh: borrowed"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Warna Aksen *</label>
                        <select name="color" required class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                            <option value="emerald">Emerald (Hijau)</option>
                            <option value="blue">Blue (Biru)</option>
                            <option value="purple">Purple (Ungu)</option>
                            <option value="amber">Amber (Kuning/Oranye)</option>
                            <option value="rose">Rose (Merah)</option>
                            <option value="gray">Gray (Abu-abu)</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="statusModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Status</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 6b. Modal Edit Status Inventaris --}}
        <div x-show="editStatusModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="editStatusModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Edit Status Inventaris</h3>
                <form :action="'{{ url('admin/inventory-statuses') }}/' + editStatusData.id" method="POST" class="space-y-3 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Status *</label>
                        <input type="text" name="name" x-model="editStatusData.name" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode (Slug) *</label>
                        <input type="text" name="code" x-model="editStatusData.code" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Warna Aksen *</label>
                        <select name="color" x-model="editStatusData.color" required class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                            <option value="emerald">Emerald (Hijau)</option>
                            <option value="blue">Blue (Biru)</option>
                            <option value="purple">Purple (Ungu)</option>
                            <option value="amber">Amber (Kuning/Oranye)</option>
                            <option value="rose">Rose (Merah)</option>
                            <option value="gray">Gray (Abu-abu)</option>
                        </select>
                    </div>
                    <div class="pt-1">
                        <x-status-toggle name="is_active" id="edit_st_is_active" x-model="editStatusData.is_active" label="Status Aktif" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="editStatusModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 7. Modal Tambah Kondisi Inventaris --}}
        <div x-show="conditionModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="conditionModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Tambah Kondisi Fisik</h3>
                <form action="{{ route('admin.inventory-conditions.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Kondisi *</label>
                        <input type="text" name="name" required placeholder="Contoh: Hilang"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode (Slug) *</label>
                        <input type="text" name="code" required placeholder="Contoh: lost"
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Warna Aksen *</label>
                        <select name="color" required class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                            <option value="emerald">Emerald (Hijau)</option>
                            <option value="blue">Blue (Biru)</option>
                            <option value="purple">Purple (Ungu)</option>
                            <option value="amber">Amber (Kuning/Oranye)</option>
                            <option value="rose">Rose (Merah)</option>
                            <option value="gray">Gray (Abu-abu)</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="conditionModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Kondisi</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 7b. Modal Edit Kondisi Inventaris --}}
        <div x-show="editConditionModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-cloak>
            <div @click.away="editConditionModal = false" class="bg-white dark:bg-gray-900 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Edit Kondisi Fisik</h3>
                <form :action="'{{ url('admin/inventory-conditions') }}/' + editConditionData.id" method="POST" class="space-y-3 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Nama Kondisi *</label>
                        <input type="text" name="name" x-model="editConditionData.name" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Kode (Slug) *</label>
                        <input type="text" name="code" x-model="editConditionData.code" required
                            class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-gray-700 dark:text-gray-300">Warna Aksen *</label>
                        <select name="color" x-model="editConditionData.color" required class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 p-2.5 text-gray-900 dark:text-white">
                            <option value="emerald">Emerald (Hijau)</option>
                            <option value="blue">Blue (Biru)</option>
                            <option value="purple">Purple (Ungu)</option>
                            <option value="amber">Amber (Kuning/Oranye)</option>
                            <option value="rose">Rose (Merah)</option>
                            <option value="gray">Gray (Abu-abu)</option>
                        </select>
                    </div>
                    <div class="pt-1">
                        <x-status-toggle name="is_active" id="edit_cd_is_active" x-model="editConditionData.is_active" label="Kondisi Aktif" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="secondary" size="sm" @click="editConditionModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    @push('scripts')
        <script>
            function switchTab(name) {
                const tabs = [
                    'units',
                    'locations',
                    'services',
                    'inventory-categories',
                    'inventory-types',
                    'inventory-statuses',
                    'inventory-conditions'
                ];

                tabs.forEach(t => {
                    const pane = document.getElementById('pane-tab-' + t);
                    const btn = document.getElementById('btn-tab-' + t);
                    if (pane) {
                        if (t === name) {
                            pane.style.removeProperty('display');
                            pane.classList.remove('hidden');
                        } else {
                            pane.style.display = 'none';
                        }
                    }
                    if (btn) {
                        if (t === name) {
                            btn.classList.add('border-telkom-600', 'text-telkom-700', 'dark:border-telkom-500',
                                'dark:text-telkom-400');
                            btn.classList.remove('border-gray-900', 'text-gray-900', 'dark:border-white',
                                'dark:text-white', 'border-transparent', 'text-gray-500');
                        } else {
                            btn.classList.remove('border-telkom-600', 'text-telkom-700', 'dark:border-telkom-500',
                                'dark:text-telkom-400', 'border-gray-900', 'text-gray-900', 'dark:border-white',
                                'dark:text-white');
                            btn.classList.add('border-transparent', 'text-gray-500');
                        }
                    }
                });
            }

            document.addEventListener('DOMContentLoaded', function() {
                const urlParams = new URLSearchParams(window.location.search);
                const initialTab = urlParams.get('tab') || 'units';
                switchTab(initialTab);
            });
        </script>
    @endpush
@endsection
