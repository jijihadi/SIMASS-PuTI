@extends('layouts.app-layout')

@section('title', 'Audit Log — Admin Console')

@section('content')
@php
    $auditSkeletonColumns = [
        ['label' => 'Waktu', 'type' => 'code'],
        ['label' => 'Aktor', 'type' => 'text'],
        ['label' => 'Aksi', 'type' => 'pill'],
        ['label' => 'Target Model', 'type' => 'code'],
        ['label' => 'Perubahan Nilai', 'type' => 'title'],
        ['label' => 'IP Address', 'type' => 'code'],
    ];
@endphp

<div x-data="createAsyncListLoader({
        baseUrl: @js(route('admin.audit-logs.index')),
        swapSelectors: ['[data-audit-table-card]'],
        onInit() {
            window.__refreshAuditLogLive = () => this.load(window.location.href, { showSkeleton: false, pushHistory: false });
        },
        onAfterSwap() {
            if (window.createIcons) window.createIcons();
        },
    })"
    class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white flex items-center gap-2 flex-wrap">
                <span>Audit Log Administratif</span>
                <span id="auditLogLiveBadge"
                    class="hidden inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900">
                    <iconify-icon icon="lucide:radio" class="text-xs shrink-0" aria-hidden="true"></iconify-icon>
                    <span>Live Stream</span>
                </span>
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Catatan seluruh mutasi data, pembuatan akun, dan aksi sistem.</p>
        </div>
        <x-button variant="secondary" size="sm" icon="arrow-left" href="{{ route('admin.dashboard') }}">
            Kembali ke Dashboard
        </x-button>
    </div>

    {{-- Search Bar --}}
    <div class="bg-white dark:bg-gray-900 p-4 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm">
        <form x-ref="filterForm" method="GET" action="{{ route('admin.audit-logs.index') }}"
            @submit.prevent="submitFilters($el)"
            @expand-search:change="submitFilters($el)"
            class="flex flex-wrap items-center gap-2.5">
            <x-expand-search name="search" :value="$search ?? ''" trigger-label="Cari Audit Log" placeholder="Cari aksi, pengguna, atau IP..." />
            <x-button type="submit" variant="primary" size="sm" icon="search">
                Cari
            </x-button>
            <x-button :href="route('admin.audit-logs.index')" variant="ghost" size="sm"
                @click.prevent="resetFilters()">
                Reset
            </x-button>
        </form>
    </div>

    {{-- Audit Logs Table with Smart Skeleton Handoff --}}
    <div class="relative" @click="handlePaginationClick($event)">
        <div x-show="showSkeleton" x-cloak
            x-transition:enter="transition duration-150 ease-out"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
            <x-table-skeleton :rows="6" :show-checkbox="false" :columns="$auditSkeletonColumns" />
        </div>

        <div x-show="!showSkeleton"
            class="transition-opacity duration-150 ease-out"
            :class="isLoading ? 'opacity-60' : 'opacity-100'">
            @include('pages.admin.audit-logs.partials.table')
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.SimassRealtime) return;

        const badge = document.getElementById('auditLogLiveBadge');
        let refreshTimer = null;

        function refreshAuditTable() {
            clearTimeout(refreshTimer);
            refreshTimer = setTimeout(() => {
                if (typeof window.__refreshAuditLogLive === 'function') {
                    window.__refreshAuditLogLive();
                }
            }, 300);
        }

        window.SimassRealtime.subscribeAuditLog({
            onConnectionChange(connected) {
                if (badge) badge.classList.toggle('hidden', !connected);
            },
            onAuditCreated(e) {
                if (typeof window.showToast === 'function' && e?.action) {
                    const actor = e.user_name || 'System';
                    window.showToast(`Audit baru: ${actor} (${e.action})`, 'info', 3500);
                }
                refreshAuditTable();
            },
        });
    });
</script>
@endpush
@endsection
