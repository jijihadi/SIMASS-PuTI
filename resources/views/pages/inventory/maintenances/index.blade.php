@extends('layouts.app-layout')

@section('title', 'Maintenance & Bulk Maintenance Terpadu')
@section('subtitle', 'Pencatatan perawatan rutin, perbaikan satuan, dan inspeksi massal tersinkronisasi dengan e-Ticket')

@section('content')
<div x-data="{
    currentTab: '{{ $activeTab ?? 'single' }}',
    smartQuery: '',
    bulkMatchCount: {{ $batches->count() }},
    scheduleMatchCount: {{ $schedules->count() }},
    applyCrossTabSearch(rawTerm = '') {
        this.smartQuery = String(rawTerm);
        const q = this.smartQuery.trim().toLowerCase();
        let bCount = 0;
        document.querySelectorAll('[data-bulk-card]').forEach((card) => {
            const match = !q || (card.textContent || '').toLowerCase().includes(q);
            card.style.display = match ? '' : 'none';
            if (match) bCount++;
        });
        let sCount = 0;
        document.querySelectorAll('[data-schedule-card]').forEach((card) => {
            const match = !q || (card.textContent || '').toLowerCase().includes(q);
            card.style.display = match ? '' : 'none';
            if (match) sCount++;
        });
        this.bulkMatchCount = bCount;
        this.scheduleMatchCount = sCount;
        if (q !== '') {
            if (this.currentTab === 'bulk' && bCount === 0 && sCount > 0) {
                this.currentTab = 'schedules';
            } else if (this.currentTab === 'schedules' && sCount === 0 && bCount > 0) {
                this.currentTab = 'bulk';
            }
        }
    }
  }"
  @expand-search:change="if ($event.target.closest('[data-maintenance-global-search]')) applyCrossTabSearch($event.detail?.value ?? '')"
  class="space-y-6">

  @if(session('success'))
    <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-400 text-sm font-semibold flex items-center gap-2">
      <iconify-icon icon="lucide:check-circle" class="text-xl shrink-0" aria-hidden="true"></iconify-icon>
      <span>{{ session('success') }}</span>
    </div>
  @endif

  @if(session('warning'))
    <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-amber-700 dark:text-amber-400 text-sm font-semibold flex items-center gap-2">
      <iconify-icon icon="lucide:alert-triangle" class="text-xl shrink-0" aria-hidden="true"></iconify-icon>
      <span>{{ session('warning') }}</span>
    </div>
  @endif

  <x-maintenance-overdue-banner />

  <!-- Top Header & Unified Tab Bar -->
  <div class="bg-white dark:bg-gray-900 p-6 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-sm space-y-4">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
      <div>
        <h2 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white">Pusat Maintenance Aset PuTI</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Kelola perawatan satuan dan batch inspeksi massal dalam satu fitur terpadu.</p>
      </div>

      <div class="flex items-center gap-2">
        <x-button variant="secondary" size="sm" icon="arrow-left" href="{{ route('inventory.index') }}">
          Ke Katalog Inventaris
        </x-button>
      </div>
    </div>

    <!-- Unified Tab Switcher & Cross-Tab Smart Search -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-t border-gray-100 dark:border-gray-800 pt-4 text-xs font-semibold">
      <div class="flex flex-wrap items-center gap-2 sm:gap-3">
        <button type="button" @click="currentTab = 'single'"
          :class="currentTab === 'single' ? 'bg-telkom-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200'"
          class="px-4 py-2 rounded-xl transition inline-flex items-center gap-2">
          <iconify-icon icon="lucide:wrench" class="text-base" aria-hidden="true"></iconify-icon>
          <span>1. Maintenance Satuan</span>
          <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-white/20">{{ $maintenances->total() }}</span>
        </button>

        <button type="button" @click="currentTab = 'bulk'"
          :class="[
            currentTab === 'bulk' ? 'bg-purple-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200',
            smartQuery.trim() !== '' && bulkMatchCount === 0 && currentTab !== 'bulk' ? 'opacity-45' : ''
          ]"
          class="px-4 py-2 rounded-xl transition inline-flex items-center gap-2">
          <iconify-icon icon="lucide:layers" class="text-base" aria-hidden="true"></iconify-icon>
          <span>2. Bulk Maintenance Massal</span>
          <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-white/20"
            x-text="smartQuery.trim() !== '' ? (bulkMatchCount + '/{{ $batches->count() }}') : '{{ $batches->total() }}'">{{ $batches->total() }}</span>
        </button>

        <button type="button" @click="currentTab = 'schedules'"
          :class="[
            currentTab === 'schedules' ? 'bg-amber-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200',
            smartQuery.trim() !== '' && scheduleMatchCount === 0 && currentTab !== 'schedules' ? 'opacity-45' : ''
          ]"
          class="px-4 py-2 rounded-xl transition inline-flex items-center gap-2">
          <iconify-icon icon="lucide:calendar-clock" class="text-base" aria-hidden="true"></iconify-icon>
          <span>3. Jadwal Rutin &amp; Reminder</span>
          <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-white/20"
            x-text="smartQuery.trim() !== '' ? (scheduleMatchCount + '/{{ $schedules->count() }}') : '{{ $schedules->count() }}'">{{ $schedules->count() }}</span>
          @if (($overdueMaintenanceSchedulesCount ?? 0) > 0)
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-600 text-white">
              {{ $overdueMaintenanceSchedulesCount }} Telat
            </span>
          @endif
        </button>
      </div>

      <div data-maintenance-global-search class="shrink-0">
        <x-expand-search name="maintenance_smart_search" value="" trigger-label="Cari Bulk &amp; Jadwal" align="right" placeholder="Filter batch bulk &amp; jadwal rutin..." />
      </div>
    </div>
  </div>

  <!-- TAB 1: Single Maintenance -->
  <div x-show="currentTab === 'single'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Log Form -->
    <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4 h-fit">
      <h3 class="font-bold text-base text-gray-900 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 flex items-center gap-2">
        <iconify-icon icon="lucide:plus-circle" class="text-base text-telkom-600" aria-hidden="true"></iconify-icon>
        <span>Catat Maintenance Satuan</span>
      </h3>

      <form action="{{ route('inventory.maintenances.store') }}" method="POST" class="space-y-3 text-xs">
        @csrf

        <div>
          <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Pilih Aset <span class="text-red-500">*</span></label>
          <select name="inventory_item_id" required class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
            <option value="">-- Pilih Aset --</option>
            @foreach($inventoryItems as $item)
              <option value="{{ $item->id }}">{{ $item->asset_code }} — {{ $item->name }} ({{ $item->condition_label }})</option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Tautkan ke Tiket Aktif (Opsional)</label>
          <select name="ticket_id" class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
            <option value="">-- Tanpa Tiket / Mandiri --</option>
            @foreach($activeTickets as $ticket)
              <option value="{{ $ticket->id }}">{{ $ticket->ticket_number }} — {{ $ticket->title }}</option>
            @endforeach
          </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
          <div>
            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Jenis</label>
            <select name="type" required class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
              <option value="preventive">Preventive (Rutin)</option>
              <option value="corrective">Corrective (Perbaikan)</option>
              <option value="inspection">Inspection (Pengecekan)</option>
            </select>
          </div>
          <div>
            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Status</label>
            <select name="status" required class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
              <option value="in_progress">Sedang Dikerjakan</option>
              <option value="completed">Selesai (Baik)</option>
              <option value="failed">Gagal / Masih Rusak</option>
            </select>
          </div>
        </div>

        <div>
          <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Kondisi Hasil Pengecekan</label>
          <select name="result_condition" class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
            <option value="good">Baik / Normal</option>
            <option value="damaged">Rusak / Bermasalah</option>
            <option value="retired">Dihapus / Afkir</option>
          </select>
        </div>

        <div>
          <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Judul Kegiatan <span class="text-red-500">*</span></label>
          <input type="text" name="title" required placeholder="Contoh: Penggantian Pasta Pendingin & Pembersihan RAM"
            class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
        </div>

        <div>
          <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Catatan Tindakan</label>
          <textarea name="action_notes" rows="2" placeholder="Detail tindakan teknis..." class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800"></textarea>
        </div>

        <div class="space-y-1.5 pt-1">
          <div class="flex items-center gap-2">
            <input id="mnt_auto_resolve_ticket" type="checkbox" name="auto_resolve_ticket" value="1" checked class="rounded text-telkom-600">
            <label for="mnt_auto_resolve_ticket" class="cursor-pointer">Otomatis tandai Tiket Selesai jika kondisi Baik</label>
          </div>
          <div class="flex items-center gap-2">
            <input id="mnt_spawn_ticket_on_damage" type="checkbox" name="spawn_ticket_on_damage" value="1" checked class="rounded text-telkom-600">
            <label for="mnt_spawn_ticket_on_damage" class="cursor-pointer">Otomatis buat Tiket Baru jika hasil Rusak</label>
          </div>
        </div>

        <x-button type="submit" variant="primary" size="md" class="w-full">
          Simpan & Sinkronkan
        </x-button>
      </form>
    </div>

    <!-- Single List -->
    @php
      $maintenanceSkeletonColumns = [
          ['label' => 'Kode', 'type' => 'code'],
          ['label' => 'Aktivitas & Aset', 'type' => 'title'],
          ['label' => 'Jenis', 'type' => 'pill'],
          ['label' => 'Status', 'type' => 'status'],
          ['label' => 'Aksi', 'align' => 'right', 'type' => 'actions'],
      ];
    @endphp
    <div x-data="createAsyncListLoader({
          baseUrl: @js(route('inventory.maintenances.index')),
          swapSelectors: ['[data-maintenance-single-list]'],
      })"
      class="lg:col-span-2 bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-100 dark:border-gray-800 pb-3">
        <h3 class="font-bold text-base text-gray-900 dark:text-white">Daftar Aktivitas Maintenance Satuan</h3>
      </div>

      <form x-ref="filterForm" method="GET" action="{{ route('inventory.maintenances.index') }}"
        @submit.prevent="submitFilters($el)"
        @expand-search:change="submitFilters($el)"
        @change="if ($event.target.matches('select')) submitFilters($el)"
        class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5 text-xs">
        <x-expand-search name="search" :value="request('search', '')" trigger-label="Cari Maintenance" placeholder="Cari kode, judul, atau aset..." />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 flex-1 min-w-0">
          <div class="min-w-0">
            <select name="type" aria-label="Filter Jenis Maintenance"
              class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-medium">
              <option value="">Semua Jenis</option>
              <option value="preventive" {{ request('type') === 'preventive' ? 'selected' : '' }}>Preventive (Rutin)</option>
              <option value="corrective" {{ request('type') === 'corrective' ? 'selected' : '' }}>Corrective (Perbaikan)</option>
              <option value="inspection" {{ request('type') === 'inspection' ? 'selected' : '' }}>Inspection (Pengecekan)</option>
            </select>
          </div>

          <div class="min-w-0">
            <select name="status" aria-label="Filter Status Maintenance"
              class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-medium">
              <option value="">Semua Status</option>
              <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>Sedang Dikerjakan</option>
              <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai (Baik)</option>
              <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Gagal / Masih Rusak</option>
            </select>
          </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <x-button type="submit" variant="primary" size="sm" icon="search">Filter</x-button>
          <x-button :href="route('inventory.maintenances.index')" variant="ghost" size="sm"
            @click.prevent="resetFilters()">Reset</x-button>
        </div>
      </form>

      <div class="relative" @click="handlePaginationClick($event)">
        <div x-show="showSkeleton" x-cloak
          x-transition:enter="transition duration-150 ease-out"
          x-transition:enter-start="opacity-0"
          x-transition:enter-end="opacity-100"
          class="rounded-2xl border border-gray-100 dark:border-gray-800 overflow-hidden">
          <x-table-skeleton :rows="5" :show-checkbox="false" :columns="$maintenanceSkeletonColumns" />
        </div>

        <div x-show="!showSkeleton"
          class="transition-opacity duration-150 ease-out"
          :class="isLoading ? 'opacity-60' : 'opacity-100'">
          @include('pages.inventory.maintenances.partials.single-list')
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 2: Bulk Maintenance Batches -->
  <div x-show="currentTab === 'bulk'" class="space-y-6">
    <!-- Action Banner -->
    <div class="bg-telkom-600 dark:bg-telkom-700 text-white rounded-3xl p-6 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
      <div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-xs font-bold uppercase tracking-wider">
          <iconify-icon icon="lucide:layers" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
          <span>Inspeksi &amp; Pemeliharaan Massal</span>
        </span>
        <h3 class="text-xl font-bold mt-2">Penugasan Bulk Maintenance</h3>
        <p class="text-xs text-telkom-100 mt-1">Periksa puluhan perangkat lab komputer sekaligus dan perbarui kondisi seluruh aset dalam 1 formulir serentak.</p>
      </div>

      <x-button :href="route('inventory.bulk.create')" variant="secondary" size="md" icon="plus-circle"
        class="!bg-white !text-telkom-700 hover:!bg-telkom-50 shadow-sm shrink-0">
        Buat Penugasan Bulk Baru
      </x-button>
    </div>

    <!-- Batches Grid -->
    <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
      <h3 class="font-bold text-base text-gray-900 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3">
        Daftar Batch Bulk Maintenance
      </h3>

      @if($batches->isEmpty())
        <div class="p-12 text-center text-xs text-gray-500">
          <p class="font-semibold text-gray-700 dark:text-gray-300">Belum ada kegiatan Bulk Maintenance yang dibuat.</p>
          <div class="mt-3">
            <x-button variant="secondary" size="sm" icon="plus" href="{{ route('inventory.bulk.create') }}">
              Mulai Penugasan Bulk Sekarang
            </x-button>
          </div>
        </div>
      @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          @foreach($batches as $batch)
            <div data-bulk-card class="p-5 rounded-2xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200/80 dark:border-gray-700 space-y-3 text-xs">
              <div class="flex items-center justify-between">
                <span class="font-mono font-bold text-purple-600">{{ $batch->batch_code }}</span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $batch->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                  {{ $batch->status_label }}
                </span>
              </div>

              <div>
                <h4 class="font-bold text-sm text-gray-900 dark:text-white">{{ $batch->title }}</h4>
                <p class="text-gray-500 mt-0.5">Tipe: <strong class="text-gray-700 dark:text-gray-300">{{ $batch->type_label }}</strong></p>
              </div>

              <div class="flex items-center justify-between text-gray-500 text-[11px] border-t border-gray-200/60 dark:border-gray-700 pt-2">
                <span>Total Aset: <strong class="text-purple-600">{{ $batch->maintenances_count }} barang</strong></span>
                <span>Petugas: {{ $batch->performer?->name ?? '-' }}</span>
              </div>

              <x-button variant="table" size="sm" href="{{ route('inventory.bulk.show', $batch) }}" class="w-full">
                Buka Lembar Pengecekan & Checklist
              </x-button>
            </div>
          @endforeach
        </div>
        <div class="pt-4">
          {{ $batches->links() }}
        </div>
      @endif
    </div>
  </div>

  <!-- TAB 3: Jadwal Rutin & Reminder -->
  @include('pages.inventory.maintenances.partials.schedules-tab')

</div>
@endsection
