@extends('layouts.app-layout')

@section('title', 'Riwayat & Arsip Tiket')
@section('subtitle', 'Pencarian dan penelusuran histori penyelesaian tiket kendala IT PuTI Surabaya')

@section('content')
@php
    $historySkeletonColumns = [
        ['label' => 'No. Tiket', 'type' => 'code'],
        ['label' => 'Judul & Lokasi', 'type' => 'title'],
        ['label' => 'Layanan', 'type' => 'text'],
        ['label' => 'Status', 'type' => 'status'],
        ['label' => 'Pelapor', 'type' => 'text'],
        ['label' => 'Selesai / Update', 'type' => 'text'],
        ['label' => 'AKSI', 'align' => 'center', 'type' => 'actions'],
    ];
@endphp

<div x-data="createAsyncListLoader({
        baseUrl: @js(route('ticket.history')),
        swapSelectors: ['[data-ticket-history-table-card]'],
    })"
    class="space-y-6">

    <!-- Search & Filter Card -->
    <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
        <form x-ref="filterForm" action="{{ route('ticket.history') }}" method="GET"
            @submit.prevent="submitFilters($el)"
            @expand-search:change="submitFilters($el)"
            @change="if ($event.target.matches('select')) submitFilters($el)"
            class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3 text-xs">

            <x-expand-search name="search" :value="request('search', '')" trigger-label="Cari Tiket" placeholder="No. tiket, judul, lokasi..." />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 flex-1 min-w-0">
                <div class="min-w-0">
                    <select name="category" id="category" aria-label="Filter Kategori Layanan"
                        class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-medium">
                        <option value="">-- Semua Kategori --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <select name="status" id="status" aria-label="Filter Status Tiket"
                        class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-medium">
                        <option value="">-- Semua Status --</option>
                        <option value="finished" {{ request('status') === 'finished' ? 'selected' : '' }}>Selesai (Finished)</option>
                        <option value="canceled" {{ request('status') === 'canceled' ? 'selected' : '' }}>Dibatalkan (Canceled)</option>
                        <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Gagal Ditangani (Failed)</option>
                        <option value="redirected" {{ request('status') === 'redirected' ? 'selected' : '' }}>Dialihkan ke Pusat (Redirected)</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>Sedang Dikerjakan (On Progress)</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Diterima (Open)</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <x-button type="submit" variant="primary" size="sm" icon="filter">
                    Filter
                </x-button>
                <x-button variant="ghost" size="sm" href="{{ route('ticket.history') }}"
                    @click.prevent="resetFilters()">
                    Reset
                </x-button>
            </div>
        </form>
    </div>

    <!-- Table List with Smart Skeleton Handoff -->
    <div class="relative" @click="handlePaginationClick($event)">
        <div x-show="showSkeleton" x-cloak
            x-transition:enter="transition duration-150 ease-out"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
            <x-table-skeleton :rows="6" :show-checkbox="false" :columns="$historySkeletonColumns" />
        </div>

        <div x-show="!showSkeleton"
            class="transition-opacity duration-150 ease-out"
            :class="isLoading ? 'opacity-60' : 'opacity-100'">
            @include('pages.ticketing.partials.history-table')
        </div>
    </div>

</div>
@endsection
