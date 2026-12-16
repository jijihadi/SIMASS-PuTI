@extends('layouts.app-layout')

@section('title', 'Manajemen Inventaris Aset IT PuTI')
@section('subtitle', 'Pencatatan aset fisik & lisensi digital, import massal, dan sinkronisasi tiket')

@section('content')
    <div x-data="inventoryPage({{ Js::from($items->pluck('id')->all()) }})" class="space-y-6">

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
        @include('pages.inventory.partials.stats')

        <!-- Streamlined Filter Toolbar (Expand Search + Compact Filters + Skeleton Handoff) -->
        <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
            <form x-ref="filterForm" action="{{ route('inventory.index') }}" method="GET"
                @submit.prevent="submitFilters($el)"
                @expand-search:change="submitFilters($el)"
                @change="if ($event.target.matches('select')) submitFilters($el)"
                class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5 text-xs">

                <x-expand-search name="search" :value="request('search', '')" placeholder="Cari kode, nama, SN, lisensi..." />

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 flex-1 min-w-0">
                    <div class="min-w-0">
                        <select name="asset_type" aria-label="Filter Tipe Aset"
                            class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-medium">
                            <option value="">Semua Tipe</option>
                            <option value="physical" {{ request('asset_type') === 'physical' ? 'selected' : '' }}>Fisik</option>
                            <option value="digital" {{ request('asset_type') === 'digital' ? 'selected' : '' }}>Digital / Lisensi</option>
                        </select>
                    </div>

                    <div class="min-w-0">
                        <select name="category" aria-label="Filter Kategori"
                            class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-medium">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0">
                        <select name="building_id" aria-label="Filter Gedung"
                            class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-medium">
                            <option value="">Semua Gedung</option>
                            @foreach ($buildings as $bld)
                                <option value="{{ $bld->id }}" {{ request('building_id') == $bld->id ? 'selected' : '' }}>{{ $bld->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0">
                        <select name="floor_id" aria-label="Filter Lantai"
                            class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-medium">
                            <option value="">Semua Lantai</option>
                            @foreach ($floors as $flr)
                                <option value="{{ $flr->id }}" {{ request('floor_id') == $flr->id ? 'selected' : '' }}>{{ $flr->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-button type="submit" variant="primary" size="sm" icon="search">
                        Filter
                    </x-button>
                    <x-button variant="ghost" size="sm" href="{{ route('inventory.index') }}"
                        @click.prevent="resetFilters()">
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
                    <form method="POST" action="{{ route('inventory.bulk-action') }}">
                        @csrf
                        <input type="hidden" name="action" value="delete">
                        <template x-for="id in selectedAssetIds" :key="'idel-' + id">
                            <input type="hidden" name="ids[]" :value="id">
                        </template>
                        <x-hold-delete-button variant="danger" size="sm" label="Tahan untuk Hapus Terpilih" holding-label="Menahan..." />
                    </form>
                    <x-button type="button" variant="ghost" size="sm" @click="selectedAssetIds = []"
                        class="!bg-white/10 hover:!bg-white/20 !text-white">
                        Batal
                    </x-button>
                </div>
            </div>
        @endcan

        <!-- Unified Table + Matched-Geometry Skeleton Handoff -->
        <div class="relative"
            data-inventory-table-wrap
            @click="const a = $event.target.closest('[data-inventory-pagination] a'); if (a && a.href) { $event.preventDefault(); loadInventory(a.href, { showSkeleton: true, pushHistory: true }); }">

            <div x-show="showSkeleton" x-cloak
                x-transition:enter="transition duration-150 ease-out"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
                <x-table-skeleton :rows="6" :show-checkbox="auth()->user()?->can('manage-inventory') ?? false" />
            </div>

            <div x-show="!showSkeleton"
                class="transition-opacity duration-150 ease-out"
                :class="isLoading ? 'opacity-60' : 'opacity-100'">
                @include('pages.inventory.partials.table')
            </div>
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
        function inventoryPage(initialAssetIds) {
            return {
                openAddModal: false,
                openExcelModal: false,
                newAssetType: 'physical',
                selectedAssetIds: [],
                allAssetIds: Array.isArray(initialAssetIds) ? initialAssetIds : [],
                isLoading: false,
                showSkeleton: false,
                abortController: null,
                graceTimer: null,
                skeletonShownAt: 0,

                init() {
                    window.__refreshInventoryLive = () => {
                        this.loadInventory(window.location.href, { showSkeleton: false, pushHistory: false });
                    };
                },

                submitFilters(form) {
                    const url = new URL(form.action, window.location.origin);
                    const fd = new FormData(form);
                    for (const [k, v] of fd.entries()) {
                        const val = String(v ?? '').trim();
                        if (val !== '') {
                            url.searchParams.set(k, val);
                        }
                    }
                    this.loadInventory(url.toString(), { showSkeleton: true, pushHistory: true });
                },

                resetFilters() {
                    const form = this.$refs.filterForm;
                    if (form) {
                        form.reset();
                        form.querySelectorAll('select').forEach((s) => { s.value = ''; });
                        if (window.jQuery) {
                            window.jQuery(form).find('select.select2-hidden-accessible').val('').trigger('change.select2');
                        }
                    }
                    window.dispatchEvent(new CustomEvent('expand-search:reset'));
                    this.loadInventory(@js(route('inventory.index')), { showSkeleton: true, pushHistory: true });
                },

                async loadInventory(rawUrl, { showSkeleton = true, pushHistory = true } = {}) {
                    if (this.abortController) {
                        this.abortController.abort();
                    }
                    clearTimeout(this.graceTimer);

                    this.abortController = new AbortController();
                    const signal = this.abortController.signal;
                    const cleanUrl = new URL(rawUrl, window.location.origin);
                    cleanUrl.searchParams.delete('partial');

                    const fetchUrl = new URL(cleanUrl.toString());
                    fetchUrl.searchParams.set('partial', '1');

                    window.dispatchEvent(new CustomEvent('action-menu:close-all'));
                    this.isLoading = true;
                    this.skeletonShownAt = 0;

                    if (showSkeleton) {
                        this.graceTimer = setTimeout(() => {
                            this.showSkeleton = true;
                            this.skeletonShownAt = performance.now();
                        }, 120);
                    }

                    try {
                        const res = await fetch(fetchUrl.toString(), {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-Inventory-Partial': '1',
                            },
                            signal,
                        });
                        if (!res.ok) {
                            throw new Error('HTTP ' + res.status);
                        }

                        const html = await res.text();
                        clearTimeout(this.graceTimer);

                        if (this.showSkeleton && this.skeletonShownAt > 0) {
                            const elapsed = performance.now() - this.skeletonShownAt;
                            if (elapsed < 220) {
                                await new Promise((resolve) => setTimeout(resolve, 220 - elapsed));
                            }
                        }
                        if (signal.aborted) return;

                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const nextStats = doc.querySelector('[data-inventory-stats]');
                        const currStats = document.querySelector('[data-inventory-stats]');
                        if (nextStats && currStats) {
                            currStats.innerHTML = nextStats.innerHTML;
                        }

                        const nextTable = doc.querySelector('[data-inventory-table-card]');
                        const currTable = document.querySelector('[data-inventory-table-card]');
                        if (nextTable && currTable) {
                            currTable.innerHTML = nextTable.innerHTML;
                            const nextIdsRaw = nextTable.getAttribute('data-asset-ids');
                            if (nextIdsRaw) {
                                currTable.setAttribute('data-asset-ids', nextIdsRaw);
                                try {
                                    this.allAssetIds = JSON.parse(nextIdsRaw);
                                } catch (_) {}
                            }
                        }

                        this.selectedAssetIds = [];
                        if (pushHistory) {
                            window.history.replaceState({}, '', cleanUrl.toString());
                        }
                    } catch (err) {
                        clearTimeout(this.graceTimer);
                        if (err && err.name === 'AbortError') return;
                        window.location.href = cleanUrl.toString();
                    } finally {
                        if (!signal.aborted) {
                            this.showSkeleton = false;
                            this.isLoading = false;
                        }
                    }
                },
            };
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (!window.SimassRealtime) return;

            let inventoryRefreshTimer = null;
            const liveBadge = document.getElementById('inventoryIndexLiveBadge');

            function refreshInventoryList() {
                clearTimeout(inventoryRefreshTimer);
                inventoryRefreshTimer = setTimeout(() => {
                    if (typeof window.__refreshInventoryLive === 'function') {
                        window.__refreshInventoryLive();
                    }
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
