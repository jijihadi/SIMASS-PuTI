@extends('layouts.app-layout')

@section('title', 'Pengadaan')
@section('subtitle', 'Daftar pengadaan barang, penawaran vendor, dan serah terima')

@section('content')
@php
    $skeletonColumns = [
        ['label' => 'Kode', 'type' => 'code'],
        ['label' => 'Judul & Sumber', 'type' => 'title'],
        ['label' => 'Jenis', 'type' => 'pill'],
        ['label' => 'PIC & Lokasi', 'type' => 'text'],
        ['label' => 'Barang & Vendor', 'align' => 'center', 'type' => 'number'],
        ['label' => 'Status', 'type' => 'status'],
        ['label' => 'Aksi', 'align' => 'right', 'type' => 'actions'],
    ];
@endphp

<div x-data="{
        ...createAsyncListLoader({
            baseUrl: @js(route('inventory.procurements.index')),
            swapSelectors: ['[data-procurement-table-card]'],
        }),
        activeStatus: @js(request('status', '')),
        selectStatusKpi(statusKey) {
            this.activeStatus = statusKey;
            const form = this.$refs.filterForm;
            if (form) {
                const statusSelect = form.querySelector('select[name=status]');
                if (statusSelect) {
                    statusSelect.value = statusKey;
                    if (window.jQuery && window.jQuery(statusSelect).hasClass('select2-hidden-accessible')) {
                        window.jQuery(statusSelect).val(statusKey).trigger('change.select2');
                    }
                }
                this.submitFilters(form);
            }
        },
        resetProcurementFilters() {
            this.activeStatus = '';
            this.resetFilters();
        }
    }"
    class="space-y-6">
    <!-- Top Header Banner & CTA -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                Pengadaan
            </h1>
        </div>

        @can('manage-inventory')
            <x-button :href="route('inventory.procurements.create')" variant="primary" size="md" icon="plus">
                Buat Pengadaan
            </x-button>
        @endcan
    </div>

    <!-- Status KPI Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
        @foreach (['draft' => 'Draf', 'spec_review' => 'Tinjau', 'approved' => 'Disetujui', 'rfq_open' => 'Penawaran Dibuka', 'executing' => 'Diproses', 'completed' => 'Selesai'] as $key => $label)
            <a href="{{ route('inventory.procurements.index', ['status' => $key]) }}"
                @click.prevent="selectStatusKpi(@js($key))"
                :class="activeStatus === @js($key) ? 'border-telkom-500 ring-1 ring-telkom-500/30' : 'border-gray-200 dark:border-gray-800'"
                class="p-4 rounded-2xl bg-white dark:bg-gray-900 border hover:border-telkom-300 transition">
                <p class="text-[11px] font-semibold text-gray-500 dark:text-gray-400">{{ $label }}</p>
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ (int) ($statusCounts[$key] ?? 0) }}</p>
            </a>
        @endforeach
    </div>

    <!-- Filter Bar -->
    <div class="p-4 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
        <form x-ref="filterForm" method="GET" action="{{ route('inventory.procurements.index') }}"
            @submit.prevent="activeStatus = $el.querySelector('select[name=status]')?.value || ''; submitFilters($el)"
            @expand-search:change="submitFilters($el)"
            @change="if ($event.target.matches('select')) { if ($event.target.name === 'status') activeStatus = $event.target.value; submitFilters($el); }"
            class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3 text-xs">

            <x-expand-search name="search" :value="request('search', '')" trigger-label="Cari Pengadaan" placeholder="Cari kode atau judul pengadaan..." />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 flex-1 min-w-0">
                <div class="min-w-0">
                    <select name="type" aria-label="Filter Jenis Pengadaan"
                        class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950 text-xs font-medium text-gray-900 dark:text-gray-100">
                        <option value="">Semua Jenis</option>
                        @foreach ($types as $t)
                            <option value="{{ $t->value }}" {{ request('type') === $t->value ? 'selected' : '' }}>{{ $t->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <select name="status" aria-label="Filter Status Pengadaan"
                        class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-950 text-xs font-medium text-gray-900 dark:text-gray-100">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}" {{ request('status') === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <x-button type="submit" variant="primary" size="sm" icon="search">Filter</x-button>
                <x-button :href="route('inventory.procurements.index')" variant="secondary" size="sm"
                    @click.prevent="resetProcurementFilters()">Reset</x-button>
            </div>
        </form>
    </div>

    <!-- Procurements Table with Smart Skeleton Handoff -->
    <div class="relative" @click="handlePaginationClick($event)">
        <div x-show="showSkeleton" x-cloak
            x-transition:enter="transition duration-150 ease-out"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-xs overflow-hidden">
            <x-table-skeleton :rows="6" :show-checkbox="false" :columns="$skeletonColumns" />
        </div>

        <div x-show="!showSkeleton"
            class="transition-opacity duration-150 ease-out"
            :class="isLoading ? 'opacity-60' : 'opacity-100'">
            @include('pages.inventory.procurements.partials.table')
        </div>
    </div>
</div>
@endsection
