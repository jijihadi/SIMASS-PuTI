@extends('layouts.app-layout')

@section('title')
  Daftar Kehadiran
@endsection
@section('subtitle', 'Riwayat presensi seluruh student staff secara real-time')



@section('content')
  @php
    $presenceSkeletonColumns = [
        ['label' => 'No', 'align' => 'center', 'type' => 'number'],
        ['label' => 'Nama', 'type' => 'avatar'],
        ['label' => 'Tanggal', 'type' => 'text'],
        ['label' => 'Waktu', 'type' => 'number'],
        ['label' => 'Durasi', 'type' => 'number'],
        ['label' => 'AKSI', 'align' => 'center', 'type' => 'actions'],
    ];
  @endphp

  <!-- ============ VIEW: DAFTAR PRESENSI ============ -->
  <section id="view-daftar"
    x-data="createAsyncListLoader({
        baseUrl: @js(route('presence.list')),
        swapSelectors: ['[data-presence-date-banner]', '[data-presence-list-card]'],
        onInit() {
            window.__refreshPresenceListLive = () => this.load(window.location.href, { showSkeleton: false, pushHistory: false });
        },
        onAfterSwap() {
            const badge = document.getElementById('presenceListLiveBadge');
            if (badge && window.SimassRealtime && window.SimassRealtime.isConnected()) {
                badge.classList.remove('hidden');
            }
            if (window.createIcons) window.createIcons();
        },
    })"
    class="view space-y-4">

    {{-- ── CARD FILTER ── --}}
    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
      <form x-ref="filterForm" method="GET" action="{{ route('presence.list') }}"
        @submit.prevent="submitFilters($el)"
        @expand-search:change="submitFilters($el)"
        @change="if ($event.target.matches('select, input[type=date]')) submitFilters($el)"
        class="p-4 lg:p-5 flex flex-col gap-5">
        <div class="flex flex-col lg:flex-row items-stretch lg:items-end gap-4 w-full">
          <div class="shrink-0">
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">Pencarian</label>
            <x-expand-search name="search" :value="request('search', '')" trigger-label="Cari Presensi" placeholder="Cari nama, NIM, atau pekerjaan..." />
          </div>

          <div class="w-full lg:w-[25%] min-w-0">
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">Filter Nama</label>
            <select name="user_id"
              class="w-full px-4 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500 transition">
              <option value="all">Semua Student Staff</option>
              @foreach ($users as $u)
                <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                  {{ $u->name }}</option>
              @endforeach
            </select>
          </div>

          <div class="w-full lg:w-[25%]">
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ request('start_date', $startDate) }}"
              class="w-full px-4 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500 transition text-gray-600 dark:text-gray-300">
          </div>

          <div class="w-full lg:w-[45%] flex flex-col sm:flex-row items-start sm:items-end gap-4">
            <div class="w-full sm:flex-1">
              <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">Tanggal Selesai</label>
              <input type="date" name="end_date" value="{{ request('end_date', $endDate) }}"
                class="w-full px-4 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500 transition text-gray-600 dark:text-gray-300">
            </div>

            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
              <x-button type="submit" variant="primary" size="filter">
                Filter
              </x-button>
              <x-button variant="ghost" size="filter" href="{{ route('presence.list') }}"
                @click.prevent="resetFilters()">
                Reset
              </x-button>
              <x-button type="button" variant="secondary" icon="download" onclick="exportPdf()" title="Export PDF" />
              @can('manage-presence')
                <x-button type="button" variant="primary" size="filter" icon="plus" onclick="openModal('manualModal')" title="Tambah Presensi Manual">
                  Manual
                </x-button>
              @endcan
            </div>
          </div>
        </div>

        {{-- Info banner --}}
        <div data-presence-date-banner
          class="flex items-center gap-3 px-4 py-3 bg-red-50/80 dark:bg-red-900/20 text-red-700 dark:text-red-400 rounded-xl text-sm border border-red-100 dark:border-red-900/30">
          <iconify-icon icon="lucide:info" class="text-xl shrink-0" aria-hidden="true"></iconify-icon>
          <p>Menampilkan data presensi dari tanggal <strong>{{ \Carbon\Carbon::parse($startDate)->translatedFormat('j F Y') }}</strong> sampai <strong>{{ \Carbon\Carbon::parse($endDate)->translatedFormat('j F Y') }}</strong>.
          </p>
        </div>
      </form>
    </div>

    {{-- ── CARD TABLE WITH SMART SKELETON HANDOFF ── --}}
    <div class="relative" @click="handlePaginationClick($event)">
      <div x-show="showSkeleton" x-cloak
        x-transition:enter="transition duration-150 ease-out"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <x-table-skeleton :rows="6" :show-checkbox="false" :columns="$presenceSkeletonColumns" />
      </div>

      <div x-show="!showSkeleton"
        class="transition-opacity duration-150 ease-out"
        :class="isLoading ? 'opacity-60' : 'opacity-100'">
        <div data-presence-list-card class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">

          {{-- Table header / title --}}
          <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between gap-3">
            <div>
              <h2 class="font-bold text-base text-gray-900 dark:text-gray-100">Daftar Presensi Student Staff</h2>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Riwayat presensi berdasarkan rentang tanggal yang
                dipilih</p>
            </div>
            <span id="presenceListLiveBadge"
              class="hidden inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900">
              <iconify-icon icon="lucide:radio" class="text-xs shrink-0" aria-hidden="true"></iconify-icon>
              <span>Live</span>
            </span>
          </div>

          <!-- Table (desktop) -->
          <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
              <thead
                class="bg-red-50/50 dark:bg-red-900/10 text-telkom-700 dark:text-telkom-400 text-xs font-bold uppercase tracking-wider border-b border-red-100 dark:border-red-900/30">
                <tr>
                  <th class="px-5 py-4 w-16 text-center">No</th>
                  <th class="px-5 py-4">Nama</th>
                  <th class="px-5 py-4">Tanggal</th>
                  <th class="px-5 py-4">Waktu</th>
                  <th class="px-5 py-4">Durasi</th>
                  <th class="px-5 py-4 text-center">AKSI</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800" id="tableBody">
                @foreach ($presensiData as $index => $d)
                  <tr
                    class="border-b border-gray-50 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                    <td class="px-5 py-3.5 text-center text-gray-500">{{ ($presences->firstItem() ?? 1) + $index }}</td>
                    <td class="px-5 py-3.5 font-semibold text-gray-900 dark:text-gray-100">
                      <div class="flex items-center gap-3">
                        <div
                          class="w-8 h-8 rounded-full bg-red-100 dark:bg-red-900/30 text-telkom-600 dark:text-telkom-400 flex items-center justify-center font-bold text-xs uppercase shrink-0">
                          @php
                            $name = $d['nama'] ?? 'U';
                            $words = explode(' ', trim($name));
                            $initials = count($words) > 1 ? substr($words[0], 0, 1) . substr($words[1], 0, 1) : substr($name, 0, 2);
                          @endphp
                          {{ strtoupper($initials) }}
                        </div>
                        {{ $d['nama'] ?? '—' }}
                      </div>
                    </td>
                    <td class="px-5 py-3.5 font-medium text-gray-600 dark:text-gray-400">{{ $d['tgl'] }}</td>
                    <td class="px-5 py-3.5 tabular-nums font-semibold">
                      <span class="text-green-600">{{ $d['cin'] }}</span> <span class="text-gray-400">-</span> <span
                        class="text-telkom-600">{{ $d['cout'] }}</span>
                    </td>
                    <td class="px-5 py-3.5 tabular-nums font-semibold text-green-600">{{ $d['durasi'] }}</td>
                    <td class="px-5 py-3.5 text-center">
                      <div class="inline-flex items-center justify-center gap-1.5">
                        @if(!$d['is_lengkap'] && Auth::id() === $d['user_id'] && !empty($d['raw_cout']))
                          <x-button type="button" variant="table-amber" onclick="openLengkapiModal({{ Js::from($d['id']) }}, {{ Js::from($d['raw_cin']) }}, {{ Js::from($d['raw_cout']) }}, {{ Js::from($d['raw_pekerjaan'] ?? '') }})" title="Lengkapi Presensi">Lengkapi</x-button>
                        @endif
                        <x-button type="button" variant="table" icon="eye"
                          onclick="openProofModal({{ Js::from($d['nama'] ?? '') }}, {{ Js::from($d['tgl']) }}, {{ Js::from($d['cin']) }}, {{ Js::from($d['pekerjaan'] ?? '') }}, {{ Js::from($d['foto'] ?? '') }})"
                          title="Lihat Bukti">
                          Bukti
                        </x-button>
                        @if(Auth::id() === $d['user_id'] || Auth::user()->can('manage-presence'))
                          <x-action-menu label="Aksi presensi {{ $d['nama'] ?? '' }}" width="w-48">
                            <button type="button" role="menuitem"
                              onclick="openEditModal({{ Js::from($d['id']) }}, {{ Js::from($d['raw_cin']) }}, {{ Js::from($d['raw_cout']) }}, {{ Js::from($d['pekerjaan'] ?? '') }})"
                              class="w-full flex items-center gap-2.5 px-3.5 py-2 text-left text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                              <iconify-icon icon="lucide:pencil" class="text-sm text-blue-600 shrink-0" aria-hidden="true"></iconify-icon>
                              <span>Edit Presensi</span>
                            </button>
                            <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>
                            <button type="button" role="menuitem"
                              onclick="confirmDelete({{ Js::from($d['id']) }})"
                              class="w-full flex items-center gap-2.5 px-3.5 py-2 text-left text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition font-semibold">
                              <iconify-icon icon="lucide:trash-2" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
                              <span>Hapus Presensi</span>
                            </button>
                          </x-action-menu>
                        @endif
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <!-- Card list (mobile) -->
          <div class="md:hidden p-4 space-y-4 bg-gray-50 dark:bg-gray-800/20" id="cardList">
            @foreach ($presensiData as $d)
              @php $s = $statusMap[$d['status']]; @endphp
              <div class="bg-white dark:bg-gray-900 p-4 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                  <div>
                    <p class="font-bold text-sm text-gray-900 dark:text-gray-100">{{ $d['nama'] ?? '—' }}</p>
                    <p class="font-medium text-xs text-gray-500 mt-0.5">{{ $d['tgl'] }}</p>
                  </div>
                  <span
                    class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $s['cls'] }}">{{ $s['label'] }}</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs mt-3">
                  <div>
                    <p class="text-gray-400 dark:text-gray-500 mb-0.5">Masuk</p>
                    <p class="font-semibold tabular-nums text-gray-950 dark:text-gray-100 text-sm">{{ $d['cin'] }}</p>
                  </div>
                  <div>
                    <p class="text-gray-400 dark:text-gray-500 mb-0.5">Pulang</p>
                    <p class="font-semibold tabular-nums text-gray-950 dark:text-gray-100 text-sm">{{ $d['cout'] }}</p>
                  </div>
                  <div>
                    <p class="text-gray-400 dark:text-gray-500 mb-0.5">Durasi</p>
                    <p class="font-semibold tabular-nums text-gray-950 dark:text-gray-100 text-sm">{{ $d['durasi'] }}</p>
                  </div>
                </div>

                <!-- Action buttons row -->
                <div class="flex flex-wrap items-center justify-end gap-2 mt-4 pt-3 border-t border-gray-100 dark:border-gray-800/80">
                  <x-button type="button" variant="table" size="table" icon="eye"
                    onclick="openProofModal({{ Js::from($d['nama'] ?? '') }}, {{ Js::from($d['tgl']) }}, {{ Js::from($d['cin']) }}, {{ Js::from($d['pekerjaan'] ?? '') }}, {{ Js::from($d['foto'] ?? '') }})"
                    title="Lihat Bukti" aria-label="Lihat Bukti" class="!p-2" />
                  @if(!$d['is_lengkap'] && Auth::id() === $d['user_id'] && !empty($d['raw_cout']))
                  <x-button type="button" variant="table-amber" size="table" icon="pencil"
                    onclick="openLengkapiModal({{ Js::from($d['id']) }}, {{ Js::from($d['raw_cin']) }}, {{ Js::from($d['raw_cout']) }}, {{ Js::from($d['raw_pekerjaan'] ?? '') }})"
                    title="Lengkapi" aria-label="Lengkapi" class="!p-2" />
                  @endif
                  @if(Auth::id() === $d['user_id'] || Auth::user()->can('manage-presence'))
                  <x-button type="button" variant="table-blue" size="table" icon="pencil"
                    onclick="openEditModal({{ Js::from($d['id']) }}, {{ Js::from($d['raw_cin']) }}, {{ Js::from($d['raw_cout']) }}, {{ Js::from($d['pekerjaan'] ?? '') }})"
                    title="Edit" aria-label="Edit" class="!p-2" />
                  <x-button type="button" variant="table-danger" size="table" icon="trash-2"
                    onclick="confirmDelete({{ Js::from($d['id']) }})"
                    title="Hapus" aria-label="Hapus" class="!p-2" />
                  @endif
                </div>
              </div>
            @endforeach
          </div>

          @if ($presences->hasPages())
            <div data-pagination class="p-4 border-t border-gray-100 dark:border-gray-800">
              {{ $presences->links() }}
            </div>
          @endif

        </div>
      </div>
    </div>
  </section>

  <!-- Modal Bukti Kehadiran -->
  <x-modal id="proofModal" size="sm" title="Bukti Kehadiran" body-class="!p-0" header-class="p-4 border-b border-gray-100 dark:border-gray-800">
    <div class="p-4 space-y-4">
      <!-- Image placeholder -->
      <div class="aspect-video bg-gray-100 dark:bg-gray-800 rounded-2xl overflow-hidden relative shadow-inner">
        <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?q=80&w=600&auto=format&fit=crop"
          alt="Bukti Kehadiran" class="w-full h-full object-cover" id="proofImage">
        <div
          class="absolute bottom-3 left-3 bg-black/60 backdrop-blur-md text-white px-3 py-1.5 rounded-xl text-xs font-medium border border-white/10 shadow-lg">
          <span id="proofDate">Tanggal</span>
        </div>
      </div>
      <div class="text-sm bg-gray-50 dark:bg-gray-800/50 p-4 rounded-2xl border border-gray-100 dark:border-gray-800">
        <div>
          <span class="text-gray-500 block mb-1">Deskripsi Pekerjaan</span>
          <p class="font-medium text-gray-900 dark:text-gray-100 text-xs leading-relaxed" id="proofDesc">Deskripsi</p>
        </div>
      </div>
    </div>
  </x-modal>

  <!-- Modal Alert / Warning -->
  <x-modal id="alertModal" size="sm" title="Perhatian" show-close-button="true">
    <div class="flex flex-col items-center text-center p-4">
      <div class="w-12 h-12 bg-amber-50 dark:bg-amber-950/30 text-amber-500 rounded-full flex items-center justify-center mb-4">
        <iconify-icon icon="lucide:alert-triangle" class="text-2xl" aria-hidden="true"></iconify-icon>
      </div>
      <p id="alertModalMessage" class="text-sm font-medium text-gray-600 dark:text-gray-400 leading-relaxed">
        Pesan alert.
      </p>
      <x-button type="button" variant="secondary" size="lg" onclick="closeModal('alertModal')"
        class="mt-6 w-full !bg-gray-900 dark:!bg-white !text-white dark:!text-gray-950 shadow-md">
        Mengerti
      </x-button>
    </div>
  </x-modal>

  <!-- Edit Modal -->
  <x-modal id="editModal" size="sm" title="Edit Presensi" body-class="!p-0" header-class="p-4 border-b border-gray-100 dark:border-gray-800">
    <form id="editForm" method="POST">
      @csrf
      @method('PUT')
      <div class="p-5 space-y-4">
        <div>
          <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jam Masuk</label>
          <input type="time" name="jam_masuk" id="editJamMasuk" required class="w-full px-4 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500">
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jam Pulang</label>
          <input type="time" name="jam_pulang" id="editJamPulang" class="w-full px-4 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500">
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Pekerjaan</label>
          <textarea name="pekerjaan" id="editPekerjaan" rows="3" class="w-full px-4 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500"></textarea>
        </div>
      </div>
      <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">
        <button type="button" onclick="closeModal('editModal')" class="px-4 py-2 text-sm font-semibold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition">Batal</button>
        <button type="submit" class="px-4 py-2 text-sm font-semibold text-white gradient-telkom rounded-xl shadow-lg hover:opacity-90 transition">Simpan Perubahan</button>
      </div>
    </form>
  </x-modal>

  @can('manage-presence')
  <!-- Manual Entry Modal -->
  <x-modal id="manualModal" size="sm" title="Tambah Presensi Manual" body-class="!p-0" header-class="p-4 border-b border-gray-100 dark:border-gray-800">
    <form method="POST" action="{{ route('presence.manual') }}">
      @csrf
      <div class="p-5 space-y-4">
        <div>
          <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Student Staff</label>
          <select name="user_id" required class="w-full px-4 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500">
            @foreach ($users as $u)
              <option value="{{ $u->id }}" @selected(old('user_id') == $u->id)>{{ $u->name }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tanggal</label>
          <input type="date" name="tanggal" required max="{{ now()->toDateString() }}" value="{{ old('tanggal', now()->toDateString()) }}" class="w-full px-4 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jam Masuk</label>
            <input type="time" name="jam_masuk" required value="{{ old('jam_masuk') }}" class="w-full px-4 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jam Pulang</label>
            <input type="time" name="jam_pulang" value="{{ old('jam_pulang') }}" class="w-full px-4 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500">
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Pekerjaan / Keterangan</label>
          <textarea name="pekerjaan" rows="3" placeholder="Contoh: Lupa check-in, HP rusak" class="w-full px-4 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500">{{ old('pekerjaan') }}</textarea>
        </div>
      </div>
      <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">
        <x-button type="button" variant="secondary" size="md" onclick="closeModal('manualModal')">Batal</x-button>
        <x-button type="submit" variant="primary" size="md">Simpan</x-button>
      </div>
    </form>
  </x-modal>
  @endcan

  <!-- Lengkapi Modal -->
  <x-modal id="lengkapiModal" size="sm" title="Lengkapi Presensi" body-class="!p-0" header-class="p-4 border-b border-gray-100 dark:border-gray-800">
    <form id="lengkapiForm" method="POST" enctype="multipart/form-data">
      @csrf
      @method('PUT')
      <div class="p-5 space-y-4">
        <div>
          <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Pekerjaan</label>
          <textarea name="pekerjaan" id="lengkapiPekerjaan" rows="3" required class="w-full px-4 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500"></textarea>
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Foto Bukti Kehadiran</label>
          <div id="cameraContainer" class="relative w-full aspect-video bg-gray-100 dark:bg-gray-800 rounded-xl overflow-hidden shadow-inner flex items-center justify-center mb-2">
            <!-- Video for live preview -->
            <video id="lengkapiVideo" autoplay playsinline class="w-full h-full object-cover hidden"></video>
            <!-- Canvas to hold the captured image -->
            <canvas id="lengkapiCanvas" class="hidden"></canvas>
            <!-- Image to display captured result -->
            <img id="lengkapiPreview" class="w-full h-full object-cover hidden" />
            
            <button type="button" id="startCameraBtn" onclick="startCamera()" class="absolute flex flex-col items-center justify-center text-gray-400 hover:text-telkom-600 transition">
              <iconify-icon icon="lucide:camera" class="text-[32px] mb-1" aria-hidden="true"></iconify-icon>
              <span class="text-xs font-medium">Buka Kamera</span>
            </button>
          </div>
          <div class="flex justify-center gap-2">
            <button type="button" id="captureBtn" onclick="capturePhoto()" class="hidden px-4 py-1.5 bg-telkom-600 hover:bg-telkom-700 text-white text-xs font-semibold rounded-lg shadow transition">Ambil Foto</button>
            <button type="button" id="retakeBtn" onclick="retakePhoto()" class="hidden px-4 py-1.5 bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-100 text-xs font-bold rounded-lg shadow-sm transition">Ulangi</button>
          </div>
          <input type="hidden" name="foto_base64" id="lengkapiFotoBase64" required>
        </div>
        <input type="hidden" name="jam_masuk" id="lengkapiJamMasuk">
        <input type="hidden" name="jam_pulang" id="lengkapiJamPulang">
      </div>
      <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">
        <x-button type="button" variant="secondary" size="md" onclick="closeModal('lengkapiModal')">Batal</x-button>
        <x-button type="submit" variant="primary" size="md">Simpan</x-button>
      </div>
    </form>
  </x-modal>

  <!-- Delete Form -->
  <form id="deleteForm" method="POST" class="hidden">
    @csrf
    @method('DELETE')
  </form>
@endsection

@push('scripts')
  <script>
    function openProofModal(nama, tgl, jam, desc, foto) {
      if (!foto) {
        document.getElementById('alertModalMessage').textContent = 'Bukti kehadiran masih belum ada.';
        openModal('alertModal');
        return;
      }
      document.getElementById('proofDate').innerText = `${tgl || '—'} - ${jam || '—'}`;
      document.getElementById('proofDesc').innerText = desc || 'Tidak ada deskripsi pekerjaan.';

      const imgEl = document.getElementById('proofImage');
      // Handle path rendering correctly
      imgEl.src = foto.startsWith('http') || foto.startsWith('/') ? foto : '/storage/' + foto;

      openModal('proofModal');
    }

    function openEditModal(id, cin, cout, pekerjaan) {
      const form = document.getElementById('editForm');
      
      form.action = `/presence/${id}`;
      window.setPickerValue('editJamMasuk', cin ? cin.substring(0, 5) : '');
      window.setPickerValue('editJamPulang', cout ? cout.substring(0, 5) : '');
      document.getElementById('editPekerjaan').value = pekerjaan;
      validateEditCheckoutTime();

      openModal('editModal');
    }

    function validateEditCheckoutTime() {
      const checkIn = document.getElementById('editJamMasuk');
      const checkOut = document.getElementById('editJamPulang');
      const isInvalid = checkIn.value && checkOut.value && checkOut.value < checkIn.value;

      checkOut.min = checkIn.value;
      checkOut.setCustomValidity(isInvalid ? 'Jam pulang tidak boleh lebih kecil dari jam masuk.' : '');

      return !isInvalid;
    }

    document.getElementById('editJamMasuk').addEventListener('input', validateEditCheckoutTime);
    document.getElementById('editJamMasuk').addEventListener('change', validateEditCheckoutTime);
    document.getElementById('editJamPulang').addEventListener('input', validateEditCheckoutTime);
    document.getElementById('editJamPulang').addEventListener('change', validateEditCheckoutTime);
    document.getElementById('editForm').addEventListener('submit', function (event) {
      if (!validateEditCheckoutTime()) {
        event.preventDefault();
        document.getElementById('editJamPulang').reportValidity();
      }
    });

    function openLengkapiModal(id, cin, cout, pekerjaan) {
      const form = document.getElementById('lengkapiForm');
      
      form.action = `/presence/${id}`;
      document.getElementById('lengkapiJamMasuk').value = cin ? cin.substring(0, 5) : '';
      document.getElementById('lengkapiJamPulang').value = cout ? cout.substring(0, 5) : '';
      document.getElementById('lengkapiPekerjaan').value = pekerjaan;

      openModal('lengkapiModal');
    }

    function confirmDelete(id) {
      window.confirmDelete(id, 'data presensi ini');
    }

    function exportPdf() {
      const userId = document.querySelector('select[name="user_id"]').value;
      const startDate = document.querySelector('input[name="start_date"]').value;
      const endDate = document.querySelector('input[name="end_date"]').value;
      window.open(`/export-pdf?filterNama=${userId}&startDate=${startDate}&endDate=${endDate}`, '_blank');
    }

    // Camera JS for Lengkapi Modal
    let videoStream = null;
    const video = document.getElementById('lengkapiVideo');
    const canvas = document.getElementById('lengkapiCanvas');
    const preview = document.getElementById('lengkapiPreview');
    const base64Input = document.getElementById('lengkapiFotoBase64');
    const startBtn = document.getElementById('startCameraBtn');
    const captureBtn = document.getElementById('captureBtn');
    const retakeBtn = document.getElementById('retakeBtn');

    function startCamera() {
      preview.classList.add('hidden');
      retakeBtn.classList.add('hidden');
      startBtn.classList.add('hidden');
      video.classList.remove('hidden');
      captureBtn.classList.remove('hidden');

      navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" } })
        .then(stream => {
          videoStream = stream;
          video.srcObject = stream;
        })
        .catch(err => {
          console.error("Camera access denied:", err);
          window.appSwal('Izin kamera ditolak atau perangkat kamera sedang digunakan aplikasi lain. Aktifkan izin kamera browser lalu coba lagi.', {
            icon: 'error',
            title: 'Kamera tidak dapat diakses'
          });
          startBtn.classList.remove('hidden');
          video.classList.add('hidden');
          captureBtn.classList.add('hidden');
        });
    }

    function capturePhoto() {
      if (!videoStream) return;
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      const ctx = canvas.getContext('2d');
      // Draw without horizontal flip (tanpa mirror)
      ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
      
      const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
      base64Input.value = dataUrl;
      preview.src = dataUrl;

      stopCamera();
      
      video.classList.add('hidden');
      captureBtn.classList.add('hidden');
      preview.classList.remove('hidden');
      retakeBtn.classList.remove('hidden');
    }

    function retakePhoto() {
      base64Input.value = '';
      startCamera();
    }

    function stopCamera() {
      if (videoStream) {
        videoStream.getTracks().forEach(track => track.stop());
        videoStream = null;
      }
    }

    // Override closeModal to also stop camera
    if (typeof window.originalCloseModal === 'undefined') {
      window.originalCloseModal = window.closeModal;
      window.closeModal = function(id) {
        if (id === 'lengkapiModal') {
          stopCamera();
          video.classList.add('hidden');
          captureBtn.classList.add('hidden');
          preview.classList.add('hidden');
          retakeBtn.classList.add('hidden');
          startBtn.classList.remove('hidden');
          base64Input.value = '';
        }
        window.originalCloseModal(id);
      }
    }

    document.addEventListener('DOMContentLoaded', () => {
      if (!window.SimassRealtime) return;

      let refreshTimer = null;
      const badge = document.getElementById('presenceListLiveBadge');

      function refreshPresenceList() {
        clearTimeout(refreshTimer);
        refreshTimer = setTimeout(() => {
          if (typeof window.__refreshPresenceListLive === 'function') {
            window.__refreshPresenceListLive();
          }
        }, 300);
      }

      window.SimassRealtime.subscribePresence({
        onConnectionChange(connected) {
          const el = document.getElementById('presenceListLiveBadge') || badge;
          if (el) el.classList.toggle('hidden', !connected);
        },
        onPresenceRecorded(e) {
          const labels = {
            check_in: 'melakukan check-in',
            check_out: 'melakukan check-out',
            updated: 'memperbarui presensi',
            deleted: 'menghapus presensi',
          };
          const actionText = labels[e?.action] || 'memperbarui presensi';
          if (typeof window.showToast === 'function' && e?.user_name) {
            window.showToast(`${e.user_name} ${actionText}`, 'info', 4000);
          }
          refreshPresenceList();
        },
      });
    });
  </script>
@endpush
