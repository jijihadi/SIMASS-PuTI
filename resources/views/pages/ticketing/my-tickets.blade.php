@extends('layouts.app-layout')

@section('title', 'Tiket Saya')
@section('subtitle', 'Daftar seluruh laporan bantuan yang telah Anda ajukan ke PuTI Surabaya')

@section('content')
@php
    $currentStatus = request()->query('status', '');
    $myTicketsSkeletonColumns = [
        ['label' => 'No. Tiket', 'type' => 'code'],
        ['label' => 'Judul Kendala', 'type' => 'title'],
        ['label' => 'Layanan', 'type' => 'text'],
        ['label' => 'Status Penanganan', 'type' => 'status'],
        ['label' => 'Teknisi Bertugas', 'type' => 'text'],
        ['label' => 'Tanggal Lapor', 'type' => 'text'],
        ['label' => 'AKSI', 'align' => 'center', 'type' => 'actions'],
    ];
    $tabs = [
        ''            => 'Semua Tiket',
        'open'        => 'Diterima',
        'in_progress' => 'Sedang Dikerjakan',
        'redirected'  => 'Dialihkan ke Pusat',
        'finished'    => 'Selesai',
        'failed'      => 'Gagal Ditangani',
        'canceled'    => 'Dibatalkan',
    ];
@endphp

<div x-data="{
        ...createAsyncListLoader({
            baseUrl: @js(route('ticket.my-tickets')),
            swapSelectors: ['[data-my-tickets-table-card]'],
        }),
        activeStatus: @js($currentStatus),
        selectStatusTab(val) {
            this.activeStatus = val;
            this.$nextTick(() => this.submitFilters(this.$refs.filterForm));
        }
    }"
    class="space-y-6">

    <!-- Header Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-white dark:bg-gray-900 p-6 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-sm">
        <div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Riwayat Pengajuan Bantuan</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Pantau progres pengerjaan kendala dan tanggapi pesan teknisi di sini.</p>
        </div>
        <x-button variant="primary" size="md" icon="plus-circle" href="{{ route('ticket.create') }}" class="shrink-0">
            Buat Tiket Baru
        </x-button>
    </div>

    <!-- Status Filter Tabs & Expand Search -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs font-semibold">
            @foreach ($tabs as $val => $label)
                <a href="{{ route('ticket.my-tickets', array_filter(['status' => $val, 'search' => request('search')])) }}"
                    @click.prevent="selectStatusTab(@js($val))"
                    :class="activeStatus === @js($val)
                        ? 'bg-telkom-600 text-white shadow-sm border-transparent'
                        : 'bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800'"
                    class="px-4 py-2 rounded-xl whitespace-nowrap border transition">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form x-ref="filterForm" method="GET" action="{{ route('ticket.my-tickets') }}"
            @submit.prevent="submitFilters($el)"
            @expand-search:change="submitFilters($el)"
            class="flex flex-wrap items-center gap-2 shrink-0">
            <input type="hidden" name="status" :value="activeStatus">
            <x-expand-search name="search" :value="request('search', '')" trigger-label="Cari Tiket Saya" align="right" placeholder="No. tiket, judul, lokasi..." />
        </form>
    </div>

    <!-- Tickets List with Smart Skeleton Handoff -->
    <div class="relative" @click="handlePaginationClick($event)">
        <div x-show="showSkeleton" x-cloak
            x-transition:enter="transition duration-150 ease-out"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
            <x-table-skeleton :rows="6" :show-checkbox="false" :columns="$myTicketsSkeletonColumns" />
        </div>

        <div x-show="!showSkeleton"
            class="transition-opacity duration-150 ease-out"
            :class="isLoading ? 'opacity-60' : 'opacity-100'">
            @include('pages.ticketing.partials.my-tickets-table')
        </div>
    </div>

</div>
@endsection
