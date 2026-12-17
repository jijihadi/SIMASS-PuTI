@extends('layouts.app-layout')

@section('title', 'Role & Permission')
@section('subtitle', 'Kelola peran dan hak akses pengguna sistem')

@section('content')
@php
    $roleSkeletonColumns = [
        ['label' => 'ID', 'align' => 'center', 'type' => 'number'],
        ['label' => 'Nama Pengguna', 'type' => 'title'],
        ['label' => 'Email', 'type' => 'text'],
        ['label' => 'Peran (Role)', 'type' => 'pill'],
        ['label' => 'AKSI', 'align' => 'center', 'type' => 'actions'],
    ];
@endphp

<!-- ============ VIEW: ROLE & PERMISSION ============ -->
<section id="view-role-permission"
    x-data="createAsyncListLoader({
        baseUrl: @js(route('role-permission')),
        swapSelectors: ['[data-role-permission-table-card]'],
    })"
    class="view space-y-6">
    <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
        <div class="p-6 border-b border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="font-bold text-lg text-gray-900 dark:text-white">Daftar Pengguna &amp; Hak Akses</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Daftar semua pengguna terdaftar dan konfigurasi peran dalam sistem</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form x-ref="filterForm" method="GET" action="{{ route('role-permission') }}"
                    @submit.prevent="submitFilters($el)"
                    @expand-search:change="submitFilters($el)"
                    class="flex flex-wrap items-center gap-2">
                    <x-expand-search name="search" :value="request('search', '')" trigger-label="Cari Pengguna" align="right" placeholder="Cari nama, username, email..." />
                </form>
                <x-button variant="secondary" size="sm" icon="arrow-left" href="{{ route('admin.dashboard') }}">
                    Kembali ke Dashboard
                </x-button>
            </div>
        </div>

        @if (session('success'))
            <div class="p-4 bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400 text-sm font-semibold border-b border-emerald-100 dark:border-emerald-900/40">
                {{ session('success') }}
            </div>
        @endif

        <div class="relative" @click="handlePaginationClick($event)">
            <div x-show="showSkeleton" x-cloak
                x-transition:enter="transition duration-150 ease-out"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100">
                <x-table-skeleton :rows="6" :show-checkbox="false" :columns="$roleSkeletonColumns" />
            </div>

            <div x-show="!showSkeleton"
                class="transition-opacity duration-150 ease-out"
                :class="isLoading ? 'opacity-60' : 'opacity-100'">
                @include('pages.partials.role-permission-table')
            </div>
        </div>
    </div>
</section>
@endsection
