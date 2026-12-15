@extends('layouts.app-layout')

@section('title', 'Buat Pengadaan Baru')
@section('subtitle', 'Susun daftar barang atau lisensi pengadaan baru dan hasilkan draf Spesifikasi Teknis serta RAB secara otomatis')

@section('content')
@php
    $defaultCategory = $categories[0] ?? 'Komputer & PC Lab';
    $defaultItems = [
        [
            'item_name' => '',
            'category' => $defaultCategory,
            'asset_type' => 'physical',
            'brand_model' => '',
            'reference_url' => '',
            'quantity' => 1,
            'unit_estimate' => 0,
            'target_location_id' => '',
            'source_item_id' => '',
        ],
    ];
    $initialItems = old('items', $defaultItems);
    if (! is_array($initialItems) || $initialItems === []) {
        $initialItems = $defaultItems;
    }
    $initialType = old('type', \App\Enums\ProcurementType::NewProcurement->value);
@endphp

<div class="space-y-6">
    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="mb-2">
                <x-button :href="route('inventory.procurements.index')" variant="secondary" size="sm" icon="arrow-left">
                    Kembali ke Daftar Pengadaan
                </x-button>
            </div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                Buat Proyek Pengadaan Baru
            </h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Masukkan satu atau beberapa barang sekaligus. Draf Spesifikasi Teknis dan RAB otomatis dibuat untuk seluruh baris.
            </p>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-800 dark:text-rose-200 text-xs font-semibold space-y-1">
            <p class="font-bold flex items-center gap-2">
                <iconify-icon icon="lucide:alert-circle" class="text-base shrink-0" aria-hidden="true"></iconify-icon>
                <span>Periksa kembali isian formulir pengadaan:</span>
            </p>
            <ul class="list-disc list-inside pl-1 space-y-0.5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('inventory.procurements.store') }}" enctype="multipart/form-data" class="space-y-6 text-xs"
        x-data="createProcurementPage(@js($initialType), @js(array_values($initialItems)), @js($defaultCategory), @js(old('budget_ceiling')))">
        @csrf

        <!-- Section 1: Informasi Proyek -->
        <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-5 sm:p-6 shadow-xs space-y-4">
            <div class="border-b border-gray-100 dark:border-gray-800 pb-3">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Informasi Proyek Pengadaan</h2>
                <p class="text-xs text-gray-500 mt-0.5">Tentukan judul, jenis pengadaan, penanggung jawab, dan batas anggaran internal (opsional).</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="sm:col-span-2">
                    <label for="proc_title" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Judul Pengadaan <span class="text-red-500">*</span></label>
                    <input id="proc_title" type="text" name="title" value="{{ old('title') }}" required
                        placeholder="Contoh: Pengadaan Perangkat Lab & Jaringan Q4"
                        class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                </div>

                <div>
                    <label for="proc_type" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Jenis Pengadaan <span class="text-red-500">*</span></label>
                    <select id="proc_type" name="type" x-model="pType" data-no-select2
                        class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                        @foreach ($types as $t)
                            <option value="{{ $t->value }}">{{ $t->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="proc_location" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Lokasi Utama</label>
                    <select id="proc_location" name="campus_location_id" data-no-select2
                        class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                        <option value="">-- Lintas Lokasi --</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" {{ (string) old('campus_location_id') === (string) $loc->id ? 'selected' : '' }}>
                                {{ $loc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="proc_pic" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">PIC Pengadaan</label>
                    <select id="proc_pic" name="pic_user_id" data-no-select2
                        class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                        @foreach ($eligiblePics as $picUser)
                            <option value="{{ $picUser->id }}" {{ (string) old('pic_user_id', auth()->id()) === (string) $picUser->id ? 'selected' : '' }}>
                                {{ $picUser->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="proc_ceiling" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Pagu Anggaran Internal (HPS Opsional)</label>
                    <input type="hidden" name="budget_ceiling" :value="budgetCeiling === null ? '' : budgetCeiling">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500 font-semibold">Rp</span>
                        <input id="proc_ceiling" type="text" inputmode="numeric" autocomplete="off"
                            :value="formatDigits(budgetCeiling, true)"
                            @input="budgetCeiling = parseNullableDigits($event.target.value); $event.target.value = formatDigits(budgetCeiling, true)"
                            placeholder="50.000.000"
                            class="w-full h-10 pl-9 pr-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950 font-mono">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label for="proc_notes" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Catatan Proyek (Opsional)</label>
                    <input id="proc_notes" type="text" name="notes" value="{{ old('notes') }}"
                        placeholder="Urgensi, referensi surat usulan, atau keterangan target instalasi..."
                        class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                </div>
            </div>
        </div>

        <!-- Section 2: Daftar Barang / Lisensi -->
        <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-800 pb-4">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">
                        Daftar Barang / Lisensi (<span x-text="items.length"></span> Baris)
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">Tambahkan beberapa perangkat atau lisensi berbeda dalam satu paket pengadaan.</p>
                </div>

                <x-button type="button" variant="table-blue" size="sm" icon="plus" @click="addRow()">
                    Tambah Baris Barang
                </x-button>
            </div>

            <div class="space-y-4">
                <template x-for="(row, idx) in items" :key="idx">
                    <div class="p-4 rounded-2xl border border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-950/60 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-[11px] uppercase tracking-wider text-telkom-600 dark:text-telkom-400">
                                Barang #<span x-text="idx + 1"></span>
                            </span>
                            <div class="flex items-center gap-3">
                                <button type="button" @click="duplicateRow(idx)"
                                    class="text-[11px] font-semibold text-indigo-600 hover:underline inline-flex items-center gap-1">
                                    <iconify-icon icon="lucide:copy" class="text-xs" aria-hidden="true"></iconify-icon>
                                    <span>Duplikat</span>
                                </button>
                                <button type="button" @click="removeRow(idx)"
                                    class="text-[11px] font-semibold text-rose-600 hover:underline inline-flex items-center gap-1">
                                    <iconify-icon icon="lucide:trash-2" class="text-xs" aria-hidden="true"></iconify-icon>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                            <div class="lg:col-span-2">
                                <label :for="'proc_item_name_' + idx" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Perangkat / Software <span class="text-red-500">*</span></label>
                                <input :id="'proc_item_name_' + idx" type="text" :name="`items[${idx}][item_name]`" x-model="row.item_name" required
                                    placeholder="Contoh: PC Workstation Core i7"
                                    class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                            </div>

                            <div>
                                <label :for="'proc_category_' + idx" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Kategori <span class="text-red-500">*</span></label>
                                <select :id="'proc_category_' + idx" :name="`items[${idx}][category]`" x-model="row.category" required data-no-select2
                                    class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat }}">{{ $cat }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label :for="'proc_asset_type_' + idx" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Tipe Aset <span class="text-red-500">*</span></label>
                                <select :id="'proc_asset_type_' + idx" :name="`items[${idx}][asset_type]`" x-model="row.asset_type" required data-no-select2
                                    class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                                    <option value="physical">Fisik / Perangkat</option>
                                    <option value="digital">Digital / Lisensi</option>
                                </select>
                            </div>

                            <div>
                                <label :for="'proc_qty_' + idx" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Qty <span class="text-red-500">*</span></label>
                                <input :id="'proc_qty_' + idx" type="number" min="1" max="500" :name="`items[${idx}][quantity]`" x-model.number="row.quantity" required
                                    class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                            </div>

                            <div>
                                <label :for="'proc_est_' + idx" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Est. Satuan (Rp)</label>
                                <input type="hidden" :name="`items[${idx}][unit_estimate]`" :value="row.unit_estimate">
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500 font-semibold">Rp</span>
                                    <input :id="'proc_est_' + idx" type="text" inputmode="numeric" autocomplete="off"
                                        :value="formatDigits(row.unit_estimate)"
                                        @input="row.unit_estimate = parseDigits($event.target.value); $event.target.value = formatDigits(row.unit_estimate)"
                                        placeholder="0"
                                        class="w-full h-10 pl-9 pr-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 font-mono">
                                </div>
                            </div>

                            <div class="lg:col-span-2">
                                <label :for="'proc_brand_' + idx" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Referensi Merk / Model</label>
                                <input :id="'proc_brand_' + idx" type="text" :name="`items[${idx}][brand_model]`" x-model="row.brand_model"
                                    placeholder="Contoh: Dell OptiPlex / Mikrotik"
                                    class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                            </div>

                            <div class="lg:col-span-2">
                                <label :for="'proc_item_loc_' + idx" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Lokasi Target Baris (Opsional)</label>
                                <select :id="'proc_item_loc_' + idx" :name="`items[${idx}][target_location_id]`" x-model="row.target_location_id" data-no-select2
                                    class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                                    <option value="">-- Ikut Lokasi Utama --</option>
                                    @foreach ($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div x-show="pType === 'replacement_full_change'" x-cloak class="lg:col-span-2">
                                <label :for="'proc_src_' + idx" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Aset Lama yang Digantikan</label>
                                <select :id="'proc_src_' + idx" :name="`items[${idx}][source_item_id]`" x-model="row.source_item_id" data-no-select2
                                    class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                                    <option value="">-- Unit Baru (Tanpa Aset Lama) --</option>
                                    @foreach ($replaceableItems as $rep)
                                        <option value="{{ $rep->id }}">{{ $rep->asset_code }} — {{ $rep->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lg:col-span-3">
                                <label :for="'proc_ref_url_' + idx" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    Link Referensi Produk untuk Vendor (Opsional)
                                </label>
                                <input :id="'proc_ref_url_' + idx" type="url" :name="`items[${idx}][reference_url]`" x-model="row.reference_url"
                                    placeholder="https://e-katalog.lkpp.go.id/... atau link datasheet / produk"
                                    class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                            </div>

                            <div class="lg:col-span-3">
                                <label :for="'proc_ref_img_' + idx" class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    Foto / Gambar Referensi untuk Vendor (Opsional, maks. 10 MB)
                                </label>
                                <div class="flex items-center gap-3">
                                    <input :id="'proc_ref_img_' + idx" type="file" :name="`items[${idx}][reference_image]`"
                                        accept=".jpg,.jpeg,.png,.webp,.heic,.heif"
                                        @change="onImageSelected(idx, $event)"
                                        class="block w-full text-xs text-gray-600 dark:text-gray-300 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border file:border-gray-200 dark:file:border-gray-700 file:bg-white dark:file:bg-gray-900 file:text-xs file:font-semibold file:text-gray-700 dark:file:text-gray-200 hover:file:bg-gray-50">
                                    <template x-if="row._previewUrl">
                                        <img :src="row._previewUrl" alt="Pratinjau referensi"
                                            class="w-10 h-10 rounded-xl object-cover border border-gray-200 dark:border-gray-700 shrink-0">
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Summary & Footer Actions -->
            <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] text-gray-500">Estimasi Awal (<span x-text="totalUnits()"></span> total unit)</p>
                    <p class="text-lg font-extrabold text-telkom-600 dark:text-telkom-400" x-text="formatRp(estimatedTotal())"></p>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2">
                    <x-button :href="route('inventory.procurements.index')" variant="secondary" size="md">
                        Batal
                    </x-button>
                    <x-button type="submit" variant="primary" size="md" icon="save">
                        Simpan &amp; Buat Proyek Pengadaan
                    </x-button>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function createProcurementPage(initialType, initialItems, defaultCategory, initialBudgetCeiling) {
    const parseDigits = (val) => {
        const cleaned = String(val ?? '').replace(/[^0-9]/g, '');
        return cleaned === '' ? 0 : Number(cleaned);
    };
    const parseNullableDigits = (val) => {
        const cleaned = String(val ?? '').replace(/[^0-9]/g, '');
        return cleaned === '' ? null : Number(cleaned);
    };
    const formatDigits = (val, allowEmpty = false) => {
        if (val === null || val === undefined || val === '') {
            return allowEmpty ? '' : '0';
        }
        const n = Number(val);
        if (Number.isNaN(n)) return allowEmpty ? '' : '0';
        return Math.round(n).toLocaleString('id-ID');
    };

    return {
        pType: initialType || '{{ \App\Enums\ProcurementType::NewProcurement->value }}',
        budgetCeiling: parseNullableDigits(initialBudgetCeiling),
        items: (Array.isArray(initialItems) && initialItems.length > 0 ? initialItems : [
            { item_name: '', category: defaultCategory, asset_type: 'physical', brand_model: '', reference_url: '', quantity: 1, unit_estimate: 0, target_location_id: '', source_item_id: '' }
        ]).map((r) => ({ reference_url: '', _previewUrl: null, ...r, unit_estimate: parseDigits(r.unit_estimate) })),
        parseDigits,
        parseNullableDigits,
        formatDigits,
        addRow() {
            this.items.push({ item_name: '', category: defaultCategory, asset_type: 'physical', brand_model: '', reference_url: '', _previewUrl: null, quantity: 1, unit_estimate: 0, target_location_id: '', source_item_id: '' });
        },
        duplicateRow(idx) {
            const src = this.items[idx];
            if (!src) return;
            this.items.splice(idx + 1, 0, { ...src, source_item_id: '', _previewUrl: null });
        },
        onImageSelected(idx, event) {
            const file = event.target?.files?.[0];
            const row = this.items[idx];
            if (!row) return;
            if (row._previewUrl) {
                URL.revokeObjectURL(row._previewUrl);
                row._previewUrl = null;
            }
            if (file && file.type && file.type.startsWith('image/')) {
                row._previewUrl = URL.createObjectURL(file);
            }
        },
        removeRow(idx) {
            if (this.items.length > 1) {
                this.items.splice(idx, 1);
            } else if (typeof window.appSwal === 'function') {
                window.appSwal('Proyek pengadaan harus memiliki minimal satu baris barang.', {
                    icon: 'warning',
                    title: 'Minimal satu baris barang diperlukan'
                });
            }
        },
        totalUnits() {
            return this.items.reduce((sum, r) => sum + (Number(r.quantity) || 0), 0);
        },
        estimatedTotal() {
            return this.items.reduce((sum, r) => sum + ((Number(r.quantity) || 0) * (Number(r.unit_estimate) || 0)), 0);
        },
        formatRp(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        }
    };
}
</script>
@endpush
@endsection
