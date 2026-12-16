@extends('layouts.app-layout')

@section('title', $procurement->procurement_code)
@section('subtitle', $procurement->title)

@section('content')
@php
    $isTerminal = $procurement->statusEnum()?->isTerminal() ?? false;
    $canManage = auth()->user()?->can('manage-inventory');
    $canApprove = auth()->user()?->hasAnyRole(['super-admin', 'unit-head']);
    $rabSchema = $latestRabDoc?->schema_json ?? \App\Models\InventoryDocumentTemplate::defaultRabSchema();
    $rabRows = $latestRabDoc?->rows_json ?? [];
    $rabSummaryRules = $latestRabDoc?->summary_rules_json ?? ($rabSchema['summary_rules'] ?? []);
    $techSchema = $latestTechDoc?->schema_json ?? \App\Models\InventoryDocumentTemplate::defaultTechSpecSchema();
    $techRows = $latestTechDoc?->rows_json ?? [];
    $initialTab = session('generated_rfq_url')
        ? 'rfq'
        : (in_array(request()->query('tab'), ['overview', 'documents', 'rfq', 'bast'], true)
            ? request()->query('tab')
            : 'overview');
@endphp

<div class="space-y-6" x-data="{ tab: @js($initialTab) }">
    <!-- Top Navigation & Workflow Actions Strip -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('inventory.procurements.index') }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-900 dark:hover:text-white transition">
            <iconify-icon icon="lucide:arrow-left" class="text-base" aria-hidden="true"></iconify-icon>
            <span>Kembali</span>
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if (! $isTerminal && $canManage && $procurement->status === 'draft')
                <form method="POST" action="{{ route('inventory.procurements.submit-spec', $procurement) }}">
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" variant="table-blue" size="sm" icon="send">Ajukan Persetujuan</x-button>
                </form>
            @endif

            @if (! $isTerminal && $canApprove && in_array($procurement->status, ['draft', 'spec_review'], true))
                <form method="POST" action="{{ route('inventory.procurements.approve', $procurement) }}"
                    data-confirm-title="Setujui {{ $procurement->procurement_code }}?"
                    data-confirm="Spesifikasi dan RAB akan dikunci agar penawaran vendor bisa dibuka."
                    data-confirm-button="Ya, Setujui">
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" variant="success" size="sm" icon="check-circle">Setujui</x-button>
                </form>
            @endif

            @if (! $isTerminal && $canManage)
                <form method="POST" action="{{ route('inventory.procurements.cancel', $procurement) }}">
                    @csrf
                    @method('PATCH')
                    <x-hold-delete-button label="Tahan untuk Batalkan" holding-label="Membatalkan..." done-label="Membatalkan..."
                        icon="x-circle" size="sm" variant="table-danger" />
                </form>
            @endif
        </div>
    </div>

    <!-- Clean Unified Summary Card -->
    <section class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="space-y-2.5 border-b border-gray-100 dark:border-gray-800 pb-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200">
                    {{ $procurement->procurement_code }}
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $procurement->status_badge_class }}">
                    {{ $procurement->status_label }}
                </span>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $procurement->type_badge_class }}">
                    {{ $procurement->type_label }}
                </span>
            </div>

            <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-snug">
                {{ $procurement->title }}
            </h1>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">PIC</p>
                <p class="font-bold text-gray-900 dark:text-white truncate mt-0.5">{{ $procurement->pic?->name ?? '-' }}</p>
            </div>

            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Lokasi</p>
                <p class="font-bold text-gray-900 dark:text-white truncate mt-0.5">{{ $procurement->campusLocation?->name ?? 'Lintas Lokasi' }}</p>
            </div>

            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Estimasi Total</p>
                <p class="font-bold font-mono text-telkom-600 dark:text-telkom-400 mt-0.5">
                    Rp {{ number_format($procurement->totalEstimatedAmount(), 0, ',', '.') }}
                </p>
            </div>

            <div class="min-w-0">
                @if ($procurement->approver)
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Disetujui Oleh</p>
                    <p class="font-bold text-emerald-600 dark:text-emerald-400 truncate mt-0.5">{{ $procurement->approver->name }}</p>
                @else
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Batas Anggaran</p>
                    <p class="font-bold font-mono text-gray-900 dark:text-white mt-0.5">
                        {{ $procurement->budget_ceiling !== null ? 'Rp '.number_format((float) $procurement->budget_ceiling, 0, ',', '.') : 'Belum diisi' }}
                    </p>
                @endif
            </div>
        </div>
    </section>

    @if ($errors->any())
        <div role="alert" class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-800 dark:text-rose-200 text-xs font-semibold space-y-1">
            @foreach ($errors->all() as $err)
                <p class="flex items-center gap-2">
                    <iconify-icon icon="lucide:alert-circle" class="text-base shrink-0" aria-hidden="true"></iconify-icon>
                    <span>{{ $err }}</span>
                </p>
            @endforeach
        </div>
    @endif

    @if (session('generated_rfq_url'))
        <div role="status" class="p-4 rounded-2xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-900 text-indigo-900 dark:text-indigo-100 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-0.5 min-w-0">
                <p class="font-bold">Tautan Penawaran Siap Dibagikan</p>
                <p class="font-mono break-all text-[11px]">{{ session('generated_rfq_url') }}</p>
            </div>
            <x-button type="button" variant="primary" size="sm" icon="copy"
                onclick="navigator.clipboard.writeText({{ Js::from(session('generated_rfq_url')) }}); if (window.showToast) window.showToast('Tautan penawaran disalin.', 'success');">
                Salin Tautan
            </x-button>
        </div>
    @endif

    <!-- Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 dark:border-gray-800 pb-3">
        @foreach ([
            ['key' => 'overview', 'label' => 'Daftar Barang', 'icon' => 'package-plus'],
            ['key' => 'documents', 'label' => 'RAB', 'icon' => 'calculator'],
            ['key' => 'rfq', 'label' => 'Penawaran Vendor', 'icon' => 'link'],
            ['key' => 'bast', 'label' => 'Serah Terima', 'icon' => 'file-check-2'],
        ] as $navTab)
            <button type="button" @click="tab = @js($navTab['key'])"
                :class="tab === @js($navTab['key'])
                    ? 'bg-telkom-600 text-white shadow-sm'
                    : 'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800'"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold active:scale-[0.98] transition duration-150">
                <iconify-icon icon="lucide:{{ $navTab['icon'] }}" class="text-base" aria-hidden="true"></iconify-icon>
                <span>{{ $navTab['label'] }}</span>
            </button>
        @endforeach
    </div>

    <!-- TAB 1: Overview & Procurement Items -->
    <div x-show="tab === 'overview'" x-cloak class="space-y-6">
        <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Daftar Barang</h2>
                </div>
                @if (! $isTerminal && $canManage)
                    <x-button type="button" variant="primary" size="sm" icon="plus" onclick="openModal('addProcItemModal')">
                        Tambah Barang
                    </x-button>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-xs">
                    <thead class="bg-gray-50 dark:bg-gray-800/60 text-gray-600 dark:text-gray-400 uppercase font-semibold">
                        <tr>
                            <th class="px-5 py-3">Barang</th>
                            <th class="px-5 py-3">Jenis &amp; Aset Terkait</th>
                            <th class="px-5 py-3">Lokasi</th>
                            <th class="px-5 py-3 text-center">Jumlah (Diterima)</th>
                            <th class="px-5 py-3 text-right">Estimasi Satuan</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($procurement->items as $item)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-start gap-3">
                                        @if ($item->reference_image_url)
                                            <a href="{{ $item->reference_image_url }}" target="_blank" rel="noopener noreferrer"
                                                title="Lihat foto referensi {{ $item->item_name }}"
                                                class="shrink-0">
                                                <img src="{{ $item->reference_image_url }}" alt="Referensi {{ $item->item_name }}"
                                                    class="w-11 h-11 rounded-xl object-cover border border-gray-200 dark:border-gray-700 hover:opacity-90 transition">
                                            </a>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-bold text-gray-900 dark:text-white">{{ $item->item_name }}</p>
                                            <p class="text-[11px] text-gray-500">{{ $item->category }} • {{ $item->brand_model ?: '-' }}</p>
                                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                                @if ($item->safe_reference_url)
                                                    <a href="{{ $item->safe_reference_url }}" target="_blank" rel="noopener noreferrer"
                                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                                        <iconify-icon icon="lucide:external-link" class="text-xs" aria-hidden="true"></iconify-icon>
                                                        <span>Lihat Referensi</span>
                                                    </a>
                                                @endif
                                                @if (! $isTerminal && $canManage)
                                                    <button type="button"
                                                        data-ref-action="{{ route('inventory.procurements.items.reference', [$procurement, $item]) }}"
                                                        data-ref-name="{{ $item->item_name }}"
                                                        data-ref-url="{{ $item->reference_url ?? '' }}"
                                                        data-ref-image="{{ $item->reference_image_url ?? '' }}"
                                                        onclick="openEditItemRefModal(this)"
                                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-gray-500 hover:text-telkom-600 dark:text-gray-400 dark:hover:text-telkom-400">
                                                        <iconify-icon icon="lucide:image-plus" class="text-xs" aria-hidden="true"></iconify-icon>
                                                        <span>{{ $item->safe_reference_url || $item->reference_image_url ? 'Ubah Referensi' : 'Tambah Referensi' }}</span>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $item->action_type_label }}</span>
                                    @if ($item->sourceItem)
                                        <p class="text-[11px] font-mono text-amber-600 mt-0.5">
                                            Mengganti: {{ $item->sourceItem->asset_code }} ({{ $item->sourceItem->status_label }})
                                        </p>
                                    @endif
                                    @if ($item->targetItem)
                                        <p class="text-[11px] font-mono text-emerald-600 mt-0.5">
                                            Aset baru: <a href="{{ route('inventory.show', $item->targetItem) }}" class="hover:underline">{{ $item->targetItem->asset_code }}</a>
                                        </p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">{{ $item->targetLocation?->name ?? $procurement->campusLocation?->name ?? '-' }}</td>
                                <td class="px-5 py-3.5 text-center font-semibold">
                                    {{ $item->quantity }} <span class="text-gray-400">({{ $item->received_quantity }})</span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono">
                                    Rp {{ number_format((float) $item->unit_estimate, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $item->status_badge_class }}">
                                        {{ $item->status_label }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Saved Documents Overview -->
        <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Dokumen &amp; BAST</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($latestRabDoc)
                        <x-button :href="route('inventory.procurements.rab.xlsx', $procurement)" variant="table-success" size="sm" icon="file-spreadsheet">
                            Unduh RAB (.xlsx)
                        </x-button>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($procurement->documents as $doc)
                    <div class="p-4 rounded-2xl border border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-950/60 flex flex-col justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase text-telkom-600 dark:text-telkom-400">{{ $doc->doc_type_label }} • v{{ $doc->version }}</p>
                            <p class="font-bold text-sm text-gray-900 dark:text-white truncate mt-1">{{ $doc->title }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $doc->created_at?->translatedFormat('j F Y, H:i') }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-200/70 dark:border-gray-800">
                            <x-button :href="route('inventory.procurements.documents.print', [$procurement, $doc])" target="_blank" variant="table" size="table" icon="printer">
                                Cetak PDF
                            </x-button>
                            <x-button :href="route('inventory.procurements.documents.xlsx', [$procurement, $doc])" variant="table-success" size="table" icon="file-spreadsheet">
                                Excel (.xlsx)
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- TAB 2: Dynamic RAB & Tech Spec Editor -->
    <div x-show="tab === 'documents'" x-cloak class="space-y-6">
        <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-5 shadow-xs space-y-4"
            x-data="rabEditor(@js($rabSchema), @js($rabRows), @js($rabSummaryRules))">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Rencana Anggaran Biaya (RAB)</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Harga modal dan margin hanya untuk internal, tidak terlihat oleh vendor.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($latestRabDoc)
                        <x-button :href="route('inventory.procurements.documents.print', [$procurement, $latestRabDoc])" target="_blank" variant="secondary" size="sm" icon="printer">
                            Cetak PDF
                        </x-button>
                        <x-button :href="route('inventory.procurements.rab.xlsx', $procurement)" variant="table-success" size="sm" icon="file-spreadsheet">
                            Unduh RAB (.xlsx)
                        </x-button>
                    @endif
                    @if (! $isTerminal && $canManage)
                        <form method="POST" action="{{ route('inventory.procurements.snapshots.freeze', $procurement) }}">
                            @csrf
                            <x-button type="submit" variant="table-blue" size="sm" icon="lock">Kunci Versi Penawaran</x-button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto border border-gray-200 dark:border-gray-800 rounded-2xl">
                <table class="w-full min-w-[780px] text-left text-xs">
                    <thead class="bg-gray-50 dark:bg-gray-800/70 text-gray-600 dark:text-gray-300 font-semibold">
                        <tr>
                            <th class="px-3 py-2.5">Nama Barang</th>
                            <th class="px-3 py-2.5">Spesifikasi</th>
                            <th class="px-3 py-2.5 w-20">Jumlah</th>
                            <th class="px-3 py-2.5 w-24">Satuan</th>
                            <th class="px-3 py-2.5 w-36">Harga Modal</th>
                            <th class="px-3 py-2.5 w-24">Margin (%)</th>
                            <th class="px-3 py-2.5 text-right">Subtotal</th>
                            @if (! $isTerminal && $canManage)
                                <th class="px-3 py-2.5 text-center w-14">Hapus</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <template x-for="(row, idx) in rows" :key="idx">
                            <tr>
                                <td class="px-3 py-2"><input type="text" x-model="row.uraian" class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950"></td>
                                <td class="px-3 py-2"><input type="text" x-model="row.spesifikasi" class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950"></td>
                                <td class="px-3 py-2"><input type="number" min="1" x-model.number="row.qty" class="w-full px-2 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950"></td>
                                <td class="px-3 py-2"><input type="text" x-model="row.satuan" class="w-full px-2 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950"></td>
                                <td class="px-3 py-2">
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-gray-400 font-semibold">Rp</span>
                                        <input type="text" inputmode="numeric" autocomplete="off"
                                            :value="formatDigits(row.harga_satuan_modal)"
                                            @input="row.harga_satuan_modal = parseDigits($event.target.value); $event.target.value = formatDigits(row.harga_satuan_modal)"
                                            class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950 font-mono">
                                    </div>
                                </td>
                                <td class="px-3 py-2"><input type="number" min="0" max="500" step="0.5" x-model.number="row.markup_pct" class="w-full px-2 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950"></td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-gray-900 dark:text-white" x-text="formatRp(calcSubtotal(row))"></td>
                                @if (! $isTerminal && $canManage)
                                    <td class="px-3 py-2 text-center">
                                        <button type="button" @click="removeRow(idx)" class="text-rose-600 hover:text-rose-700 font-bold p-1" title="Hapus baris">
                                            <iconify-icon icon="lucide:trash-2" class="text-base" aria-hidden="true"></iconify-icon>
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            @if (! $isTerminal && $canManage)
                <form method="POST" action="{{ route('inventory.procurements.documents.store', $procurement) }}" @submit="prepareSubmit" class="flex flex-wrap items-center justify-between gap-3">
                    @csrf
                    <input type="hidden" name="doc_type" value="rab">
                    <input type="hidden" name="title" value="RAB {{ $procurement->procurement_code }}">
                    <input type="hidden" name="schema_json" :value="JSON.stringify(schema)">
                    <input type="hidden" name="rows_json" :value="JSON.stringify(rows)">
                    <input type="hidden" name="summary_rules_json" :value="JSON.stringify(summaryRules)">

                    <x-button type="button" variant="secondary" size="sm" icon="plus" @click="addRow">Tambah Baris</x-button>

                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <p class="text-[11px] text-gray-500">Total Estimasi (termasuk PPN 11%)</p>
                            <p class="text-sm font-extrabold text-telkom-600 dark:text-telkom-400" x-text="formatRp(grandTotal())"></p>
                        </div>
                        <x-button type="submit" variant="primary" size="sm" icon="save">Simpan RAB</x-button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <!-- TAB 3: RFQ Invites & Comparison Matrix -->
    <div x-show="tab === 'rfq'" x-cloak class="space-y-6">
        @if (! $isTerminal && $canManage)
            <form method="POST" action="{{ route('inventory.procurements.rfq.store', $procurement) }}"
                class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-5 shadow-xs space-y-4 text-xs">
                @csrf
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">Buat Tautan Penawaran</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Tiap vendor mendapat tautan khusus. Harga modal dan batas anggaran disembunyikan.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 font-semibold">
                        Versi Penawaran: v{{ $latestSnapshot?->version ?? 'Otomatis (v1)' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <label for="rfq_vendor_name" class="block font-semibold mb-1">Nama Vendor <span class="text-red-500">*</span></label>
                        <input id="rfq_vendor_name" type="text" name="vendor_name" required placeholder="PT Solusi Jaringan"
                            class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                    </div>
                    <div>
                        <label for="rfq_vendor_email" class="block font-semibold mb-1">Email</label>
                        <input id="rfq_vendor_email" type="email" name="vendor_email" placeholder="sales@vendor.co.id"
                            class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                    </div>
                    <div>
                        <label for="rfq_vendor_phone" class="block font-semibold mb-1">WhatsApp / Telepon</label>
                        <input id="rfq_vendor_phone" type="text" name="vendor_phone" placeholder="0812..."
                            class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                    </div>
                    <div>
                        <label for="rfq_expires_days" class="block font-semibold mb-1">Berlaku (Hari)</label>
                        <input id="rfq_expires_days" type="number" min="1" max="60" name="expires_days" value="7"
                            class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                    </div>
                </div>

                <div class="flex justify-end">
                    <x-button type="submit" variant="primary" size="sm" icon="link">Buat Tautan</x-button>
                </div>
            </form>
        @endif

        <!-- RFQ Comparison Matrix -->
        <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-gray-100 dark:border-gray-800">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Perbandingan Penawaran</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-left text-xs">
                    <thead class="bg-gray-50 dark:bg-gray-800/60 text-gray-600 dark:text-gray-400 uppercase font-semibold">
                        <tr>
                            <th class="px-5 py-3">Vendor</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Total Penawaran</th>
                            <th class="px-5 py-3">Lampiran</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($procurement->rfqInvites as $invite)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-gray-900 dark:text-white">{{ $invite->vendor_name }}</p>
                                    <p class="text-[11px] text-gray-500">{{ $invite->vendor_email ?: ($invite->vendor_phone ?: '-') }}</p>
                                    @if ($invite->publicUrl())
                                        <button type="button"
                                            onclick="navigator.clipboard.writeText(@js($invite->publicUrl())); if (window.showToast) window.showToast('Tautan penawaran disalin.', 'info');"
                                            class="mt-1 inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 hover:underline">
                                            <iconify-icon icon="lucide:copy" class="text-xs" aria-hidden="true"></iconify-icon>
                                            <span>Salin Tautan</span>
                                        </button>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $invite->status_badge_class }}">
                                        {{ $invite->status_label }}
                                    </span>
                                    <p class="text-[11px] text-gray-500 mt-1">Batas: {{ $invite->expires_at?->translatedFormat('j F Y, H:i') ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono font-bold">
                                    {{ $invite->quoted_total !== null ? 'Rp '.number_format((float) $invite->quoted_total, 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($invite->attachment_path)
                                        <x-button :href="route('inventory.procurements.rfq.quote-pdf', [$procurement, $invite])" variant="table" size="table" icon="file-text">
                                            Unduh PDF
                                        </x-button>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right space-x-1 whitespace-nowrap">
                                    @if (! $isTerminal && $canManage && $invite->submitted_at && ! $invite->is_winner)
                                        <form method="POST" action="{{ route('inventory.procurements.rfq.revision', [$procurement, $invite]) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="table" size="table">Minta Revisi</x-button>
                                        </form>
                                    @endif

                                    @if (! $isTerminal && $canApprove && $invite->submitted_at && ! $invite->is_winner)
                                        <form method="POST" action="{{ route('inventory.procurements.rfq.award', [$procurement, $invite]) }}" class="inline"
                                            data-confirm-title="Pilih {{ $invite->vendor_name }} sebagai pemenang?"
                                            data-confirm="Penawaran vendor lain akan ditutup dan pengadaan masuk tahap pengerjaan."
                                            data-confirm-button="Ya, Pilih Pemenang">
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="success" size="table" icon="award">Pilih Pemenang</x-button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-gray-500">Belum ada vendor diundang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 4: Partial Delivery & BAST Commissioning -->
    <div x-show="tab === 'bast'" x-cloak class="space-y-6">
        <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-5 shadow-xs space-y-5">
            <div>
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Serah Terima Barang &amp; BAST</h2>
                <p class="text-xs text-gray-500 mt-0.5">Barang yang diterima otomatis masuk ke Inventaris. Aset lama akan dinonaktifkan pada pengadaan penggantian.</p>
            </div>

            @if (! $isTerminal && $canManage)
                <form method="POST" action="{{ route('inventory.procurements.commission', $procurement) }}" class="space-y-4 text-xs">
                    @csrf
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-800 rounded-2xl">
                        <table class="w-full min-w-[720px] text-left text-xs">
                            <thead class="bg-gray-50 dark:bg-gray-800/60 text-gray-600 dark:text-gray-400 uppercase font-semibold">
                                <tr>
                                    <th class="px-4 py-3">Barang</th>
                                    <th class="px-4 py-3 text-center">Sisa</th>
                                    <th class="px-4 py-3 w-36">Diterima Sekarang</th>
                                    <th class="px-4 py-3">Nomor Seri (Opsional)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach ($procurement->items as $item)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <p class="font-bold text-gray-900 dark:text-white">{{ $item->item_name }}</p>
                                            <p class="text-[11px] text-gray-500">{{ $item->received_quantity }} dari {{ $item->quantity }} diterima</p>
                                        </td>
                                        <td class="px-4 py-3 text-center font-bold">{{ $item->remainingQuantity() }}</td>
                                        <td class="px-4 py-3">
                                            <input type="number" min="0" max="{{ $item->remainingQuantity() }}"
                                                name="deliveries[{{ $item->id }}][receive_qty]"
                                                value="0"
                                                {{ $item->remainingQuantity() === 0 ? 'disabled' : '' }}
                                                class="w-full h-9 px-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                                        </td>
                                        <td class="px-4 py-3">
                                            <textarea name="deliveries[{{ $item->id }}][serial_numbers]" rows="2"
                                                {{ $item->remainingQuantity() === 0 ? 'disabled' : '' }}
                                                placeholder="SN-001, SN-002 (pisahkan koma atau baris baru)"
                                                class="w-full px-2.5 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950"></textarea>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div>
                        <label for="bast_notes" class="block font-semibold mb-1">Catatan Pemeriksaan (Opsional)</label>
                        <input id="bast_notes" type="text" name="bast_notes" placeholder="Contoh: Unit lengkap, segel utuh, lolos uji fungsi"
                            class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                    </div>

                    <div class="flex justify-end">
                        <x-button type="submit" variant="primary" size="md" icon="check-square">
                            Catat Penerimaan &amp; Buat BAST
                        </x-button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>

@if (! $isTerminal && $canManage)
<x-modal id="addProcItemModal" size="md" title="Tambah Barang">
    <form method="POST" action="{{ route('inventory.procurements.items.store', $procurement) }}" enctype="multipart/form-data" class="space-y-4 text-xs">
        @csrf
        <div>
            <label for="add_item_name" class="block font-semibold mb-1">Nama Barang <span class="text-red-500">*</span></label>
            <input id="add_item_name" type="text" name="item_name" required class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="add_category" class="block font-semibold mb-1">Kategori <span class="text-red-500">*</span></label>
                <select id="add_category" name="category" required data-no-select2 class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="add_asset_type" class="block font-semibold mb-1">Tipe</label>
                <select id="add_asset_type" name="asset_type" data-no-select2 class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                    <option value="physical">Fisik</option>
                    <option value="digital">Digital / Lisensi</option>
                </select>
            </div>
            <div>
                <label for="add_qty" class="block font-semibold mb-1">Jumlah</label>
                <input id="add_qty" type="number" min="1" max="500" name="quantity" value="1" required class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
            </div>
            <div x-data="{ rawEstimate: 0 }">
                <label for="add_est" class="block font-semibold mb-1">Estimasi Satuan</label>
                <input type="hidden" name="unit_estimate" :value="rawEstimate">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500 font-semibold">Rp</span>
                    <input id="add_est" type="text" inputmode="numeric" autocomplete="off" value="0"
                        @input="const c = $event.target.value.replace(/[^0-9]/g, ''); rawEstimate = c === '' ? 0 : Number(c); $event.target.value = rawEstimate.toLocaleString('id-ID')"
                        class="w-full h-10 pl-9 pr-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950 font-mono">
                </div>
            </div>
        </div>
        <div>
            <label for="add_source_item" class="block font-semibold mb-1">Aset yang Diganti (Opsional)</label>
            <select id="add_source_item" name="source_item_id" data-no-select2 class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
                <option value="">Tanpa Aset Lama</option>
                @foreach ($replaceableItems as $rep)
                    <option value="{{ $rep->id }}">{{ $rep->asset_code }} — {{ $rep->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="add_reference_url" class="block font-semibold mb-1">Tautan Referensi (Opsional)</label>
            <input id="add_reference_url" type="url" name="reference_url" placeholder="https://e-katalog.lkpp.go.id/... atau tautan produk"
                class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
        </div>
        <div>
            <label for="add_reference_image" class="block font-semibold mb-1">Foto Referensi (Opsional, maks. 10 MB)</label>
            <input id="add_reference_image" type="file" name="reference_image" accept=".jpg,.jpeg,.png,.webp,.heic,.heif"
                class="block w-full text-xs text-gray-600 dark:text-gray-300 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border file:border-gray-200 dark:file:border-gray-700 file:bg-white dark:file:bg-gray-900 file:font-semibold">
        </div>
        <div class="pt-2 flex justify-end gap-2">
            <x-button type="button" variant="secondary" size="sm" onclick="closeModal('addProcItemModal')">Batal</x-button>
            <x-button type="submit" variant="primary" size="sm" icon="plus">Simpan Barang</x-button>
        </div>
    </form>
</x-modal>

<x-modal id="editProcItemRefModal" size="md" title="Referensi Barang">
    <form id="editProcItemRefForm" method="POST" action="" enctype="multipart/form-data" class="space-y-4 text-xs">
        @csrf
        @method('PATCH')
        <p class="text-xs text-gray-500">
            Barang: <strong id="editProcItemRefName" class="text-gray-900 dark:text-white">-</strong>
        </p>
        <div>
            <label for="edit_reference_url" class="block font-semibold mb-1">Tautan Referensi (Opsional)</label>
            <input id="edit_reference_url" type="url" name="reference_url" placeholder="https://..."
                class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950">
        </div>
        <div id="editProcItemCurrentImageWrap" class="hidden space-y-2 p-3 rounded-2xl bg-gray-50 dark:bg-gray-950 border border-gray-200 dark:border-gray-800">
            <p class="font-semibold text-gray-700 dark:text-gray-300">Foto Saat Ini</p>
            <img id="editProcItemCurrentImage" src="" alt="Foto saat ini"
                class="max-h-36 rounded-xl object-contain border border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-2">
                <input id="remove_reference_image" type="checkbox" name="remove_reference_image" value="1"
                    class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                <label for="remove_reference_image" class="cursor-pointer font-semibold text-rose-600">Hapus foto ini</label>
            </div>
        </div>
        <div>
            <label for="edit_reference_image" class="block font-semibold mb-1">Ganti Foto (Opsional, maks. 10 MB)</label>
            <input id="edit_reference_image" type="file" name="reference_image" accept=".jpg,.jpeg,.png,.webp,.heic,.heif"
                class="block w-full text-xs text-gray-600 dark:text-gray-300 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border file:border-gray-200 dark:file:border-gray-700 file:bg-white dark:file:bg-gray-900 file:font-semibold">
            <p class="text-[11px] text-gray-400 mt-1">Klik <strong>Kunci Versi Penawaran</strong> di tab RAB agar perubahan ini muncul pada tautan penawaran baru.</p>
        </div>
        <div class="pt-2 flex justify-end gap-2">
            <x-button type="button" variant="secondary" size="sm" onclick="closeModal('editProcItemRefModal')">Batal</x-button>
            <x-button type="submit" variant="primary" size="sm" icon="save">Simpan</x-button>
        </div>
    </form>
</x-modal>
@endif

@push('scripts')
<script>
function openEditItemRefModal(btn) {
    const form = document.getElementById('editProcItemRefForm');
    const nameEl = document.getElementById('editProcItemRefName');
    const urlInput = document.getElementById('edit_reference_url');
    const fileInput = document.getElementById('edit_reference_image');
    const removeCb = document.getElementById('remove_reference_image');
    const imgWrap = document.getElementById('editProcItemCurrentImageWrap');
    const imgEl = document.getElementById('editProcItemCurrentImage');

    if (form) form.action = btn.dataset.refAction || '';
    if (nameEl) nameEl.textContent = btn.dataset.refName || '-';
    if (urlInput) urlInput.value = btn.dataset.refUrl || '';
    if (fileInput) fileInput.value = '';
    if (removeCb) removeCb.checked = false;

    const currentImg = btn.dataset.refImage || '';
    if (currentImg && imgWrap && imgEl) {
        imgEl.src = currentImg;
        imgWrap.classList.remove('hidden');
    } else if (imgWrap) {
        imgWrap.classList.add('hidden');
    }

    openModal('editProcItemRefModal');
}

function rabEditor(schema, initialRows, summaryRules) {
    return {
        schema: schema || { columns: [] },
        rows: Array.isArray(initialRows) && initialRows.length > 0 ? initialRows : [
            { uraian: '', spesifikasi: '', qty: 1, satuan: 'Unit', harga_satuan_modal: 0, markup_pct: 0 }
        ],
        summaryRules: Array.isArray(summaryRules) ? summaryRules : [],
        addRow() {
            this.rows.push({ uraian: '', spesifikasi: '', qty: 1, satuan: 'Unit', harga_satuan_modal: 0, markup_pct: 0 });
        },
        removeRow(idx) {
            if (this.rows.length > 1) {
                this.rows.splice(idx, 1);
            }
        },
        calcSubtotal(row) {
            const qty = Number(row.qty) || 0;
            const modal = Number(row.harga_satuan_modal) || 0;
            const markup = Number(row.markup_pct) || 0;
            return Math.round(qty * Math.round(modal * (1 + markup / 100)));
        },
        grandTotal() {
            const dpp = this.rows.reduce((sum, r) => sum + this.calcSubtotal(r), 0);
            return Math.round(dpp * 1.11);
        },
        formatRp(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        },
        formatDigits(val) {
            const n = Number(val);
            if (Number.isNaN(n)) return '0';
            return Math.round(n).toLocaleString('id-ID');
        },
        parseDigits(val) {
            const cleaned = String(val ?? '').replace(/[^0-9]/g, '');
            return cleaned === '' ? 0 : Number(cleaned);
        },
        prepareSubmit() {
            this.rows = this.rows.map((r) => ({
                ...r,
                harga_satuan_jual: Math.round((Number(r.harga_satuan_modal) || 0) * (1 + (Number(r.markup_pct) || 0) / 100)),
                subtotal_internal: this.calcSubtotal(r)
            }));
        }
    };
}
</script>
@endpush
@endsection
