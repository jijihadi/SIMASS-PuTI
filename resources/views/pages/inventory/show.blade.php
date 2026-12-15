@extends('layouts.app-layout')

@section('title', 'Detail Aset ' . $item->asset_code)
@section('subtitle', $item->name)

@section('content')
@php
  $isPhysicalOverdue = $item->asset_type === 'physical' && $item->isMaintenanceOverdue();
  $isPhysicalComingSoon = $item->asset_type === 'physical' && $item->isMaintenanceComingSoon();
  $daysRemaining = $item->maintenanceDaysRemaining();

  $isDigitalExpired = $item->asset_type === 'digital' && $item->renewal_date && $item->renewal_date->isPast();
  $digitalDaysRemaining = ($item->asset_type === 'digital' && $item->renewal_date && ! $item->renewal_date->isPast())
    ? (int) now()->startOfDay()->diffInDays($item->renewal_date->copy()->startOfDay())
    : null;
  $isDigitalComingSoon = $digitalDaysRemaining !== null && $digitalDaysRemaining <= 30;
@endphp

<div x-data="{
    assetType: @js($item->asset_type),
    editing: {{ $errors->any() ? 'true' : 'false' }},
  }" class="space-y-6">

  {{-- Top Navigation & Sync Feedback --}}
  <div class="flex flex-wrap items-center justify-between gap-3">
    <x-button variant="secondary" size="sm" icon="arrow-left" href="{{ route('inventory.index') }}">
      Kembali ke Daftar Inventaris
    </x-button>

    <span id="inventoryShowLiveBadge"
      class="hidden inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900">
      <iconify-icon icon="lucide:radio" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
      <span>Live Sync</span>
    </span>
  </div>

  @if(session('success'))
    <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-emerald-800 dark:text-emerald-300 text-sm font-semibold flex items-center gap-2.5">
      <iconify-icon icon="lucide:check-circle" class="text-lg shrink-0" aria-hidden="true"></iconify-icon>
      <span>{{ session('success') }}</span>
    </div>
  @endif

  @if(session('error'))
    <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-800 dark:text-rose-300 text-sm font-semibold flex items-center gap-2.5">
      <iconify-icon icon="lucide:alert-circle" class="text-lg shrink-0" aria-hidden="true"></iconify-icon>
      <span>{{ session('error') }}</span>
    </div>
  @endif

  {{-- Full-Container Maintenance / License Alert Banner (Visibility + Signifier + Direct Affordance) --}}
  @if($isPhysicalOverdue)
    <div role="alert"
      class="rounded-3xl border border-rose-300 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/35 p-5 sm:p-6 text-rose-950 dark:text-rose-100 shadow-xs space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
          <div class="w-11 h-11 rounded-2xl bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
            <iconify-icon icon="lucide:alert-octagon" class="text-2xl" aria-hidden="true"></iconify-icon>
          </div>
          <div class="space-y-1">
            <p class="text-[11px] font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300">
              Peringatan Maintenance Terlambat
            </p>
            <h3 class="text-base sm:text-lg font-extrabold text-rose-950 dark:text-white">
              Jadwal Maintenance Terlewat {{ abs((int) ($daysRemaining ?? 0)) }} Hari
            </h3>
            <p class="text-xs text-rose-800 dark:text-rose-200">
              Aset ini melewati tanggal rawat berkala yang dijadwalkan. Segera lakukan pemeriksaan dan catat hasilnya.
            </p>
          </div>
        </div>

        @can('manage-maintenance')
          <x-button :href="route('inventory.maintenances.index')" variant="danger" size="md" icon="wrench" class="shrink-0 w-full sm:w-auto">
            Catat Maintenance
          </x-button>
        @endcan
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-4 border-t border-rose-200/80 dark:border-rose-900/70 text-xs">
        <div>
          <p class="text-[10px] font-bold uppercase tracking-wider text-rose-700/80 dark:text-rose-300/80">Siklus Maintenance</p>
          <p class="font-bold mt-0.5">{{ $item->maintenance_cycle_label ?? 'Tidak ditentukan' }}</p>
        </div>
        <div>
          <p class="text-[10px] font-bold uppercase tracking-wider text-rose-700/80 dark:text-rose-300/80">Jadwal Rawat Berikutnya</p>
          <p class="font-bold mt-0.5">{{ $item->next_maintenance_date?->translatedFormat('j F Y') ?? 'Belum diset' }}</p>
        </div>
        <div>
          <p class="text-[10px] font-bold uppercase tracking-wider text-rose-700/80 dark:text-rose-300/80">Lokasi Aset</p>
          <p class="font-semibold mt-0.5">{{ $item->display_location }}</p>
        </div>
      </div>
    </div>
  @elseif($isPhysicalComingSoon)
    <div role="status"
      class="rounded-3xl border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/35 p-5 sm:p-6 text-amber-950 dark:text-amber-100 shadow-xs space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
          <div class="w-11 h-11 rounded-2xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
            <iconify-icon icon="lucide:clock" class="text-2xl" aria-hidden="true"></iconify-icon>
          </div>
          <div class="space-y-1">
            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">
              Pengingat Jadwal Maintenance
            </p>
            <h3 class="text-base sm:text-lg font-extrabold text-amber-950 dark:text-white">
              Jatuh Tempo Maintenance ({{ $daysRemaining === 0 ? 'Hari Ini' : 'H-' . $daysRemaining }})
            </h3>
            <p class="text-xs text-amber-800 dark:text-amber-200">
              Jadwal servis berkala untuk aset ini sudah dekat. Siapkan teknisi atau catat pemeliharaan tepat waktu.
            </p>
          </div>
        </div>

        @can('manage-maintenance')
          <x-button :href="route('inventory.maintenances.index')" variant="warning" size="md" icon="wrench" class="shrink-0 w-full sm:w-auto">
            Catat Maintenance
          </x-button>
        @endcan
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-4 border-t border-amber-200/80 dark:border-amber-900/70 text-xs">
        <div>
          <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700/80 dark:text-amber-300/80">Siklus Maintenance</p>
          <p class="font-bold mt-0.5">{{ $item->maintenance_cycle_label ?? 'Tidak ditentukan' }}</p>
        </div>
        <div>
          <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700/80 dark:text-amber-300/80">Jadwal Rawat Berikutnya</p>
          <p class="font-bold mt-0.5">{{ $item->next_maintenance_date?->translatedFormat('j F Y') ?? 'Belum diset' }}</p>
        </div>
        <div>
          <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700/80 dark:text-amber-300/80">Lokasi Aset</p>
          <p class="font-semibold mt-0.5">{{ $item->display_location }}</p>
        </div>
      </div>
    </div>
  @elseif($isDigitalExpired)
    <div role="alert"
      class="rounded-3xl border border-rose-300 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/35 p-5 sm:p-6 text-rose-950 dark:text-rose-100 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div class="flex items-start gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
          <iconify-icon icon="lucide:shield-alert" class="text-2xl" aria-hidden="true"></iconify-icon>
        </div>
        <div class="space-y-1">
          <p class="text-[11px] font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300">
            Peringatan Lisensi Digital
          </p>
          <h3 class="text-base sm:text-lg font-extrabold text-rose-950 dark:text-white">
            Lisensi Kadaluarsa Sejak {{ $item->renewal_date->translatedFormat('j F Y') }}
          </h3>
          <p class="text-xs text-rose-800 dark:text-rose-200">
            Segera perbarui langganan dan catat tanggal pembaruan baru pada data aset.
          </p>
        </div>
      </div>

      @can('manage-inventory')
        <x-button type="button" variant="danger" size="md" icon="pencil" @click="editing = true" class="shrink-0 w-full sm:w-auto">
          Perbarui Lisensi
        </x-button>
      @endcan
    </div>
  @elseif($isDigitalComingSoon)
    <div role="status"
      class="rounded-3xl border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/35 p-5 sm:p-6 text-amber-950 dark:text-amber-100 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div class="flex items-start gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
          <iconify-icon icon="lucide:clock" class="text-2xl" aria-hidden="true"></iconify-icon>
        </div>
        <div class="space-y-1">
          <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">
            Pengingat Pembaruan Lisensi
          </p>
          <h3 class="text-base sm:text-lg font-extrabold text-amber-950 dark:text-white">
            Lisensi Berakhir Dalam {{ $digitalDaysRemaining }} Hari ({{ $item->renewal_date->translatedFormat('j F Y') }})
          </h3>
          <p class="text-xs text-amber-800 dark:text-amber-200">
            Siapkan proses perpanjangan lisensi sebelum masa aktif berakhir.
          </p>
        </div>
      </div>

      @can('manage-inventory')
        <x-button type="button" variant="warning" size="md" icon="pencil" @click="editing = true" class="shrink-0 w-full sm:w-auto">
          Perbarui Lisensi
        </x-button>
      @endcan
    </div>
  @endif

  {{-- Primary Asset Identity & Read-First Key Facts Card --}}
  <section class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-xs space-y-5">
    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
      <div class="space-y-2 min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <span class="font-mono text-xs font-bold text-telkom-600 dark:text-telkom-400">{{ $item->asset_code }}</span>
          <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $item->asset_type_badge_class }}">
            <iconify-icon icon="lucide:{{ $item->asset_type_icon }}" class="text-xs" aria-hidden="true"></iconify-icon>
            <span>{{ $item->asset_type_label }}</span>
          </span>
          <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $item->status_badge_class }}">
            {{ $item->status_label }}
          </span>
          <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $item->condition_badge_class }}">
            Kondisi: {{ $item->condition_label }}
          </span>
        </div>

        <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">
          {{ $item->name }}
        </h2>

        <p class="text-xs text-gray-500 dark:text-gray-400">
          {{ $item->category }}
          @if($item->asset_type === 'physical' && $item->brand_model)
            <span> · {{ $item->brand_model }}</span>
          @endif
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        @if($item->asset_type === 'digital' && $item->access_url)
          <x-button :href="$item->access_url" target="_blank" rel="noopener noreferrer" variant="secondary" size="md" icon="external-link">
            Akses Portal
          </x-button>
        @endif

        @can('manage-inventory')
          <x-button x-show="!editing" type="button" variant="primary" size="md" icon="pencil" @click="editing = true">
            Edit Data Aset
          </x-button>
          <x-button x-show="editing" x-cloak type="button" variant="secondary" size="md" icon="x" @click="editing = false">
            Tutup Form Edit
          </x-button>
        @endcan
      </div>
    </div>

    {{-- Scannable Key Facts Strip (Law of Proximity + Natural Mapping) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-5 border-t border-gray-100 dark:border-gray-800 text-xs">
      @if($item->asset_type === 'physical')
        <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
          <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Merk / Model</p>
          <p class="font-semibold text-gray-900 dark:text-white mt-1">{{ $item->brand_model ?: 'Belum dicatat' }}</p>
        </div>
        <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
          <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Serial Number</p>
          <p class="font-mono font-semibold text-gray-900 dark:text-white mt-1">{{ $item->serial_number ?: 'Belum dicatat' }}</p>
        </div>
        <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
          <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Lokasi Penempatan</p>
          <p class="font-semibold text-gray-900 dark:text-white mt-1">{{ $item->display_location }}</p>
        </div>
        <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
          <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Jadwal Maintenance</p>
          <p class="font-semibold text-gray-900 dark:text-white mt-1">
            {{ $item->maintenance_cycle_label ?? 'Tanpa Rutin' }}
          </p>
          <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
            Berikutnya: {{ $item->next_maintenance_date ? $item->next_maintenance_date->translatedFormat('j F Y') : 'Belum diset' }}
          </p>
        </div>
      @else
        <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
          <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Siklus Pembayaran</p>
          <p class="font-semibold text-gray-900 dark:text-white mt-1">{{ $item->billing_cycle_label ?? 'Tidak ditentukan' }}</p>
        </div>
        <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
          <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Tanggal Pembaruan Lisensi</p>
          <p class="font-semibold text-gray-900 dark:text-white mt-1">
            {{ $item->renewal_date ? $item->renewal_date->translatedFormat('j F Y') : 'Tanpa batas waktu' }}
          </p>
        </div>
        <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
          <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Alamat Akses / Portal</p>
          @if($item->access_url)
            <a href="{{ $item->access_url }}" target="_blank" rel="noopener noreferrer"
              class="font-semibold text-telkom-600 dark:text-telkom-400 hover:underline mt-1 block truncate">
              {{ $item->access_url }}
            </a>
          @else
            <p class="font-semibold text-gray-500 mt-1">Belum dicatat</p>
          @endif
        </div>
        <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
          <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Penerima Hak Akses</p>
          <p class="font-semibold text-gray-900 dark:text-white mt-1">{{ $item->access_recipients ?: 'Belum dicatat' }}</p>
        </div>
      @endif
    </div>

    @if($item->notes)
      <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800 text-xs">
        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Catatan Tambahan</p>
        <p class="text-gray-700 dark:text-gray-300 mt-1 leading-relaxed">{{ $item->notes }}</p>
      </div>
    @endif
  </section>

  {{-- Progressive-Disclosure Chunked Edit Form (Hick's Law + Miller's Law + Full-Width Breathing Room) --}}
  @can('manage-inventory')
  <section x-show="editing" x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 scale-[0.97]"
    x-transition:enter-end="opacity-100 scale-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 scale-100"
    x-transition:leave-end="opacity-0 scale-[0.97]"
    class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-xs space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-100 dark:border-gray-800 pb-4">
      <div>
        <h3 class="font-bold text-base text-gray-900 dark:text-white">Edit Informasi Aset</h3>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
          Perubahan status, kondisi, atau lokasi dicatat otomatis pada riwayat audit inventaris.
        </p>
      </div>
    </div>

    @if($errors->any())
      <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-800 dark:text-rose-300 text-xs space-y-1">
        <p class="font-bold">Gagal menyimpan pembaruan aset:</p>
        <ul class="list-disc list-inside space-y-0.5">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form action="{{ route('inventory.update', $item) }}" method="POST" class="space-y-6 text-xs">
      @csrf
      @method('PUT')

      {{-- Chunk 1: Identitas & Status Operasional --}}
      <div class="space-y-3">
        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">1. Identitas &amp; Status Operasional</p>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div class="md:col-span-2 lg:col-span-1">
            <label for="inv_name" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
              Nama Aset <span class="text-red-500">*</span>
            </label>
            <input id="inv_name" type="text" name="name" value="{{ old('name', $item->name) }}" required
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
          </div>

          <div>
            <label for="inv_asset_type" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Tipe Aset</label>
            <select id="inv_asset_type" name="asset_type" x-model="assetType"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
              <option value="physical" {{ old('asset_type', $item->asset_type) === 'physical' ? 'selected' : '' }}>Fisik</option>
              <option value="digital" {{ old('asset_type', $item->asset_type) === 'digital' ? 'selected' : '' }}>Digital</option>
            </select>
          </div>

          <div>
            <label for="inv_category" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Kategori</label>
            <select id="inv_category" name="category"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
              @foreach($categories as $cat)
                <option value="{{ $cat }}" {{ old('category', $item->category) === $cat ? 'selected' : '' }}>{{ $cat }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label for="inv_status" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Status Operasional</label>
            <select id="inv_status" name="status"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
              @foreach($statuses as $st)
                <option value="{{ $st->value }}" {{ old('status', $item->status) === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label for="inv_condition" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Kondisi</label>
            <select id="inv_condition" name="condition"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
              @foreach($conditions as $cd)
                <option value="{{ $cd->value }}" {{ old('condition', $item->condition) === $cd->value ? 'selected' : '' }}>{{ $cd->label() }}</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>

      {{-- Chunk 2A: Spesifikasi, Lokasi & Jadwal Maintenance (Fisik) --}}
      <template x-if="assetType === 'physical'">
        <div class="space-y-4 pt-5 border-t border-gray-100 dark:border-gray-800">
          <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">2. Spesifikasi, Lokasi &amp; Jadwal Maintenance</p>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
              <label for="inv_brand" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Merk / Model</label>
              <input id="inv_brand" type="text" name="brand_model" value="{{ old('brand_model', $item->brand_model) }}"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
            </div>

            <div>
              <label for="inv_serial" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Serial Number</label>
              <input id="inv_serial" type="text" name="serial_number" value="{{ old('serial_number', $item->serial_number) }}"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white font-mono">
            </div>

            <div>
              <label for="inv_building" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Gedung</label>
              <select id="inv_building" name="building_id"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
                <option value="">-- Pilih Gedung --</option>
                @foreach($buildings as $b)
                  <option value="{{ $b->id }}" {{ (string) old('building_id', $item->building_id) === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
              </select>
            </div>

            <div>
              <label for="inv_floor" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Lantai</label>
              <select id="inv_floor" name="floor_id"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
                <option value="">-- Pilih Lantai --</option>
                @foreach($floors as $f)
                  <option value="{{ $f->id }}" {{ (string) old('floor_id', $item->floor_id) === (string) $f->id ? 'selected' : '' }}>{{ $f->name }}</option>
                @endforeach
              </select>
            </div>

            <div class="md:col-span-2 lg:col-span-2">
              <label for="inv_loc_detail" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Detail Ruangan / Meja</label>
              <input id="inv_loc_detail" type="text" name="location_detail" value="{{ old('location_detail', $item->location_detail) }}"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
            </div>

            <div>
              <label for="inv_cycle" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Siklus Maintenance</label>
              <select id="inv_cycle" name="maintenance_cycle"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
                <option value="">-- Tanpa Rutin --</option>
                <option value="weekly" {{ old('maintenance_cycle', $item->maintenance_cycle) === 'weekly' ? 'selected' : '' }}>Mingguan (7 Hari)</option>
                <option value="biweekly" {{ old('maintenance_cycle', $item->maintenance_cycle) === 'biweekly' ? 'selected' : '' }}>2 Mingguan (14 Hari)</option>
                <option value="monthly" {{ old('maintenance_cycle', $item->maintenance_cycle) === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                <option value="quarterly" {{ old('maintenance_cycle', $item->maintenance_cycle) === 'quarterly' ? 'selected' : '' }}>Triwulan (3 Bulan)</option>
                <option value="semester" {{ old('maintenance_cycle', $item->maintenance_cycle) === 'semester' ? 'selected' : '' }}>Semester (6 Bulan)</option>
                <option value="yearly" {{ old('maintenance_cycle', $item->maintenance_cycle) === 'yearly' ? 'selected' : '' }}>Tahunan</option>
              </select>
            </div>

            <div>
              <label for="inv_next_mnt" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Jadwal Rawat Berikutnya</label>
              <input id="inv_next_mnt" type="date" name="next_maintenance_date"
                value="{{ old('next_maintenance_date', $item->next_maintenance_date?->format('Y-m-d')) }}"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
            </div>
          </div>
        </div>
      </template>

      {{-- Chunk 2B: Konfigurasi Lisensi Digital --}}
      <template x-if="assetType === 'digital'">
        <div class="space-y-4 pt-5 border-t border-gray-100 dark:border-gray-800">
          <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">2. Konfigurasi Lisensi &amp; Akses</p>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
              <label for="inv_billing" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Siklus Lisensi</label>
              <select id="inv_billing" name="billing_cycle"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
                <option value="yearly" {{ old('billing_cycle', $item->billing_cycle) === 'yearly' ? 'selected' : '' }}>Tahunan (Yearly)</option>
                <option value="monthly" {{ old('billing_cycle', $item->billing_cycle) === 'monthly' ? 'selected' : '' }}>Bulanan (Monthly)</option>
              </select>
            </div>

            <div>
              <label for="inv_renewal" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Tanggal Diperbarui</label>
              <input id="inv_renewal" type="date" name="renewal_date"
                value="{{ old('renewal_date', $item->renewal_date?->format('Y-m-d')) }}"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
            </div>

            <div>
              <label for="inv_url" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Alamat Akses / URL</label>
              <input id="inv_url" type="url" name="access_url" value="{{ old('access_url', $item->access_url) }}" placeholder="https://..."
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
            </div>

            <div class="md:col-span-2 lg:col-span-3">
              <label for="inv_recipients" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Penerima Hak Akses</label>
              <textarea id="inv_recipients" name="access_recipients" rows="2"
                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">{{ old('access_recipients', $item->access_recipients) }}</textarea>
            </div>
          </div>
        </div>
      </template>

      {{-- Chunk 3: Catatan & Alasan Audit --}}
      <div class="space-y-3 pt-5 border-t border-gray-100 dark:border-gray-800">
        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">3. Catatan &amp; Audit Perubahan</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label for="inv_notes" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Catatan Tambahan</label>
            <textarea id="inv_notes" name="notes" rows="2"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">{{ old('notes', $item->notes) }}</textarea>
          </div>

          <div>
            <label for="inv_history_notes" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Alasan Perubahan (Dicatat di Histori)</label>
            <input id="inv_history_notes" type="text" name="history_notes" value="{{ old('history_notes') }}"
              placeholder="Contoh: Penggantian nomor seri / relokasi meja"
              class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
          </div>
        </div>
      </div>

      {{-- Form Footer Actions (Fitts's Law: Save anchored right, separated from Danger Zone) --}}
      <div class="flex flex-wrap items-center justify-end gap-2.5 pt-4 border-t border-gray-100 dark:border-gray-800">
        <x-button type="button" variant="secondary" size="md" @click="editing = false">
          Batal
        </x-button>
        <x-button type="submit" variant="primary" size="md" icon="save">
          Simpan Pembaruan Aset
        </x-button>
      </div>
    </form>
  </section>
  @endcan

  {{-- Balanced 2-Column Workspace: Histories (Left) + Tickets, Maintenances & Isolated Danger Zone (Right) --}}
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    {{-- Left 7 cols: Audit Histories --}}
    <div class="lg:col-span-7 bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-xs space-y-4">
      <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
        <div class="flex items-center gap-2">
          <iconify-icon icon="lucide:history" class="text-base text-telkom-600 dark:text-telkom-400" aria-hidden="true"></iconify-icon>
          <h3 class="font-bold text-sm text-gray-900 dark:text-white">
            Riwayat Perubahan Lokasi, Status &amp; Kondisi ({{ $item->histories->count() }})
          </h3>
        </div>
        <span class="text-[11px] text-gray-400">Audit Log Otomatis</span>
      </div>

      @if($item->histories->isEmpty())
        <p class="text-xs text-gray-500 py-6 text-center">Belum ada riwayat mutasi atau perubahan tercatat pada aset ini.</p>
      @else
        <div class="relative pl-6 border-l-2 border-telkom-200 dark:border-telkom-900/70 space-y-4 text-xs">
          @foreach($item->histories as $history)
            <div class="relative">
              <div class="absolute -left-[31px] top-1.5 w-3.5 h-3.5 rounded-full bg-telkom-600 border-2 border-white dark:border-gray-900"></div>

              <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200/70 dark:border-gray-700 space-y-1.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="px-2 py-0.5 rounded-full bg-telkom-50 dark:bg-telkom-950/60 text-telkom-700 dark:text-telkom-300 font-bold text-[11px]">
                    {{ $history->change_type_label }}
                  </span>
                  <span class="text-[11px] text-gray-400">
                    {{ $history->created_at->translatedFormat('j F Y, H:i') }} · Oleh {{ $history->user?->name ?? 'Sistem' }}
                  </span>
                </div>

                @if($history->old_location || $history->new_location)
                  <div class="text-[11px] text-gray-700 dark:text-gray-300 flex flex-wrap items-center gap-1">
                    <span class="font-semibold text-gray-500">Lokasi:</span>
                    <span class="line-through text-gray-400">{{ $history->old_location ?: '-' }}</span>
                    <iconify-icon icon="lucide:arrow-right" class="text-xs text-gray-400" aria-hidden="true"></iconify-icon>
                    <span class="font-bold text-gray-900 dark:text-white">{{ $history->new_location ?: '-' }}</span>
                  </div>
                @endif

                @if($history->old_status || $history->new_status)
                  <div class="text-[11px] text-gray-700 dark:text-gray-300 flex flex-wrap items-center gap-1">
                    <span class="font-semibold text-gray-500">Status:</span>
                    <span class="line-through text-gray-400">{{ \App\Models\InventoryHistory::formatStatusLabel($history->old_status) }}</span>
                    <iconify-icon icon="lucide:arrow-right" class="text-xs text-gray-400" aria-hidden="true"></iconify-icon>
                    <span class="font-bold text-gray-900 dark:text-white">{{ \App\Models\InventoryHistory::formatStatusLabel($history->new_status) }}</span>
                  </div>
                @endif

                @if($history->old_condition || $history->new_condition)
                  <div class="text-[11px] text-gray-700 dark:text-gray-300 flex flex-wrap items-center gap-1">
                    <span class="font-semibold text-gray-500">Kondisi:</span>
                    <span class="line-through text-gray-400">{{ \App\Models\InventoryHistory::formatConditionLabel($history->old_condition) }}</span>
                    <iconify-icon icon="lucide:arrow-right" class="text-xs text-gray-400" aria-hidden="true"></iconify-icon>
                    <span class="font-bold text-gray-900 dark:text-white">{{ \App\Models\InventoryHistory::formatConditionLabel($history->new_condition) }}</span>
                  </div>
                @endif

                @if($history->notes)
                  <p class="text-gray-600 dark:text-gray-400 text-[11px] bg-white dark:bg-gray-900/60 p-2 rounded-xl border border-gray-100 dark:border-gray-800">
                    {{ $history->notes }}
                  </p>
                @endif
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>

    {{-- Right 5 cols: Tickets, Maintenances & Isolated Danger Zone --}}
    <div class="lg:col-span-5 space-y-6">

      {{-- Linked Tickets --}}
      <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-xs space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
          <div class="flex items-center gap-2">
            <iconify-icon icon="lucide:ticket" class="text-base text-telkom-600 dark:text-telkom-400" aria-hidden="true"></iconify-icon>
            <h3 class="font-bold text-sm text-gray-900 dark:text-white">Riwayat Tiket Terkait ({{ $item->tickets->count() }})</h3>
          </div>
        </div>
        @if($item->tickets->isEmpty())
          <p class="text-xs text-gray-500 py-2">Belum ada tiket yang ditautkan ke aset ini.</p>
        @else
          <div class="space-y-2.5 text-xs">
            @foreach($item->tickets as $ticket)
              <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200/70 dark:border-gray-700 flex items-center justify-between gap-3">
                <div class="min-w-0">
                  <a href="{{ route('ticket.show', $ticket) }}" class="font-mono font-bold text-telkom-600 dark:text-telkom-400 hover:underline">{{ $ticket->ticket_number }}</a>
                  <p class="font-semibold text-gray-900 dark:text-white mt-0.5 truncate">{{ $ticket->title }}</p>
                  <p class="text-[11px] text-gray-500 mt-0.5">Status: <strong>{{ $ticket->user_status_label }}</strong> · Teknisi: {{ $ticket->assignee?->name ?? '-' }}</p>
                </div>
                <x-button :href="route('ticket.show', $ticket)" variant="table" size="table" class="shrink-0">
                  Buka Tiket
                </x-button>
              </div>
            @endforeach
          </div>
        @endif
      </div>

      {{-- Maintenance History --}}
      <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-xs space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 gap-2">
          <div class="flex items-center gap-2 min-w-0">
            <iconify-icon icon="lucide:wrench" class="text-base text-telkom-600 dark:text-telkom-400 shrink-0" aria-hidden="true"></iconify-icon>
            <h3 class="font-bold text-sm text-gray-900 dark:text-white truncate">Riwayat Maintenance ({{ $item->maintenances->count() }})</h3>
          </div>
          @can('manage-maintenance')
            <x-button :href="route('inventory.maintenances.index')" variant="table-primary" size="table" icon="plus" class="shrink-0">
              Catat
            </x-button>
          @endcan
        </div>
        @if($item->maintenances->isEmpty())
          <p class="text-xs text-gray-500 py-2">Belum ada catatan maintenance pada aset ini.</p>
        @else
          <div class="space-y-2.5 text-xs">
            @foreach($item->maintenances as $mnt)
              <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200/70 dark:border-gray-700 space-y-1">
                <div class="flex items-center justify-between gap-2">
                  <span class="font-mono font-bold text-telkom-600 dark:text-telkom-400">{{ $mnt->maintenance_code }} ({{ strtoupper($mnt->type) }})</span>
                  <span class="font-bold text-[11px] px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200">{{ $mnt->status_label }}</span>
                </div>
                <p class="font-semibold text-gray-900 dark:text-white">{{ $mnt->title }}</p>
                @if($mnt->action_notes)
                  <p class="text-gray-600 dark:text-gray-400">{{ $mnt->action_notes }}</p>
                @endif
                <p class="text-[11px] text-gray-400">Petugas: {{ $mnt->performer?->name ?? '-' }} · Dimulai: {{ $mnt->started_at ? $mnt->started_at->translatedFormat('j F Y, H:i') : '-' }}</p>
              </div>
            @endforeach
          </div>
        @endif
      </div>

      {{-- Isolated Danger Zone (Don Norman Constraint + Slip Error Prevention) --}}
      @can('manage-inventory')
        <div class="rounded-3xl border border-rose-200/80 dark:border-rose-900/60 bg-rose-50/40 dark:bg-rose-950/15 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="space-y-0.5">
            <h4 class="font-bold text-xs uppercase tracking-wider text-rose-700 dark:text-rose-400">Zona Berbahaya</h4>
            <p class="text-xs text-gray-600 dark:text-gray-400">
              Menghapus aset ini secara permanen tidak dapat dibatalkan.
            </p>
          </div>
          <form action="{{ route('inventory.destroy', $item) }}" method="POST"
            data-confirm-title="Aset {{ $item->name }} akan dihapus permanen"
            data-confirm="Seluruh data aset dan riwayat terkait akan hilang dan tidak akan bisa dikembalikan."
            data-confirm-button="Ya, Hapus">
            @csrf
            @method('DELETE')
            <x-button type="submit" variant="table-danger" size="md" icon="trash-2" class="shrink-0">
              Hapus Aset
            </x-button>
          </form>
        </div>
      @endcan

    </div>
  </div>

</div>

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', () => {
    if (!window.SimassRealtime) return;

    const currentItemId = @js($item->id);
    const badge = document.getElementById('inventoryShowLiveBadge');

    window.SimassRealtime.subscribeInventory({
      onConnectionChange(connected) {
        if (badge) badge.classList.toggle('hidden', !connected);
      },
      onItemUpdated(e) {
        if (!e || String(e.id) !== String(currentItemId)) return;

        if (e.action === 'deleted') {
          if (typeof window.showToast === 'function') {
            window.showToast(`Aset ${e.asset_code || ''} baru saja dihapus oleh operator lain.`, 'warning', 5000);
          }
          return;
        }

        if (typeof window.showToast === 'function') {
          window.showToast(
            `Aset ${e.asset_code || ''} diperbarui (${e.status_label || e.status} · ${e.condition_label || e.condition})`,
            'info',
            4500
          );
        }

        const isEditingForm = document.activeElement && document.activeElement.matches('input, textarea, select');
        if (!isEditingForm) {
          setTimeout(() => window.location.reload(), 1200);
        }
      },
    });
  });
</script>
@endpush
@endsection
