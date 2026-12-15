@extends('layouts.app-layout')

@section('title', 'Pengadaan Aset')
@section('subtitle', 'Pengadaan unit baru, penggantian penuh, RAB dinamis, RFQ vendor, dan penerimaan BAST')

@section('content')
<div class="space-y-6">
    <!-- Top Header Banner & CTA -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                Pengadaan Aset &amp; Proyek
            </h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Khusus pengadaan perangkat/lisensi baru dan penggantian total. Pemeliharaan rutin tetap di Maintenance &amp; Bulk.
            </p>
        </div>

        @can('manage-inventory')
            <x-button :href="route('inventory.procurements.create')" variant="primary" size="md" icon="plus">
                Buat Pengadaan Baru
            </x-button>
        @endcan
    </div>

    <!-- Status KPI Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
        @foreach (['draft' => 'Draft', 'spec_review' => 'Review Spec', 'approved' => 'Disetujui', 'rfq_open' => 'RFQ Dibuka', 'executing' => 'Eksekusi', 'completed' => 'Selesai'] as $key => $label)
            <a href="{{ route('inventory.procurements.index', ['status' => $key]) }}"
                class="p-4 rounded-2xl bg-white dark:bg-gray-900 border {{ request('status') === $key ? 'border-telkom-500 ring-1 ring-telkom-500/30' : 'border-gray-200 dark:border-gray-800' }} hover:border-telkom-300 transition">
                <p class="text-[11px] font-semibold text-gray-500 dark:text-gray-400">{{ $label }}</p>
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ (int) ($statusCounts[$key] ?? 0) }}</p>
            </a>
        @endforeach
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('inventory.procurements.index') }}"
        class="p-4 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode PGD-PUTI atau judul pengadaan..."
                class="w-full h-10 px-3.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950 text-xs text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-telkom-500/20 focus:border-telkom-500">
        </div>

        <select name="type" data-no-select2
            class="h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950 text-xs font-medium text-gray-900 dark:text-gray-100">
            <option value="">Semua Jenis Pengadaan</option>
            @foreach ($types as $t)
                <option value="{{ $t->value }}" {{ request('type') === $t->value ? 'selected' : '' }}>{{ $t->label() }}</option>
            @endforeach
        </select>

        <select name="status" data-no-select2
            class="h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950 text-xs font-medium text-gray-900 dark:text-gray-100">
            <option value="">Semua Status</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->value }}" {{ request('status') === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
            @endforeach
        </select>

        <div class="flex items-center gap-2">
            <x-button type="submit" variant="primary" size="sm" icon="search">Filter</x-button>
            @if (request()->hasAny(['search', 'type', 'status']))
                <x-button :href="route('inventory.procurements.index')" variant="secondary" size="sm">Reset</x-button>
            @endif
        </div>
    </form>

    <!-- Procurements Table -->
    <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-xs">
                <thead class="bg-gray-50 dark:bg-gray-800/60 text-gray-600 dark:text-gray-400 uppercase font-semibold border-b border-gray-100 dark:border-gray-800">
                    <tr>
                        <th class="px-5 py-3.5">Kode</th>
                        <th class="px-5 py-3.5">Judul &amp; Asal</th>
                        <th class="px-5 py-3.5">Jenis</th>
                        <th class="px-5 py-3.5">PIC &amp; Lokasi</th>
                        <th class="px-5 py-3.5 text-center">Item / RFQ</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($procurements as $proc)
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/30 transition">
                            <td class="px-5 py-3.5 font-mono font-bold text-telkom-600 dark:text-telkom-400 whitespace-nowrap">
                                <a href="{{ route('inventory.procurements.show', $proc) }}" class="hover:underline">
                                    {{ $proc->procurement_code }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 max-w-xs">
                                <p class="font-bold text-gray-900 dark:text-white truncate">{{ $proc->title }}</p>
                                @if ($proc->sourceTicket)
                                    <p class="text-[11px] text-gray-500 mt-0.5">Tiket #{{ $proc->sourceTicket->ticket_number }}</p>
                                @elseif ($proc->sourceBulkBatch)
                                    <p class="text-[11px] text-gray-500 mt-0.5">Batch {{ $proc->sourceBulkBatch->batch_code }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $proc->type_badge_class }}">
                                    {{ $proc->typeEnum()?->shortLabel() ?? $proc->type_label }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-gray-800 dark:text-gray-200">{{ $proc->pic?->name ?? '-' }}</p>
                                <p class="text-[11px] text-gray-500">{{ $proc->campusLocation?->name ?? 'Lintas Lokasi' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                <span class="font-bold text-gray-900 dark:text-white">{{ $proc->items_count }}</span> item /
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $proc->rfq_invites_count }}</span> vendor
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $proc->status_badge_class }}">
                                    {{ $proc->status_label }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <x-button :href="route('inventory.procurements.show', $proc)" variant="table-blue" size="table" icon="eye">
                                    Detail
                                </x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-gray-500 dark:text-gray-400">
                                Belum ada proyek pengadaan. Klik "Buat Pengadaan Baru" atau eskalasi aset rusak dari Tiket / Maintenance Batch.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($procurements->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-gray-800">
                {{ $procurements->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
