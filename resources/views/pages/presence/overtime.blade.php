@extends('layouts.app-layout')

@section('title', 'Overtime & Lembur')
@section('subtitle', 'Kelola kelebihan jam kerja harian dan alokasikan untuk melengkapi hari kerja lainnya.')



@section('content')
  @php
    $overtimeSkeletonColumns = [
        ['label' => 'No', 'align' => 'center', 'type' => 'number'],
        ['label' => 'Nama Student Staff', 'type' => 'avatar'],
        ['label' => 'Tanggal Lembur', 'type' => 'text'],
        ['label' => 'Durasi Lembur', 'type' => 'number'],
        ['label' => 'Saldo Tersisa', 'type' => 'number'],
        ['label' => 'Status', 'align' => 'center', 'type' => 'status'],
        ['label' => 'AKSI', 'align' => 'center', 'type' => 'actions'],
    ];
  @endphp
  <!-- ============ VIEW: OVERTIME ============ -->
  <section id="view-overtime"
    x-data="createAsyncListLoader({
        baseUrl: @js(route('presence.overtime')),
        swapSelectors: ['[data-overtime-date-banner]', '[data-overtime-tables]'],
    })"
    class="view space-y-6">
    <!-- Rekap Overtime -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div
        class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
          <iconify-icon icon="lucide:clock" class="text-2xl" aria-hidden="true"></iconify-icon>
        </div>
        <div>
          <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">TOTAL AKUMULASI LEMBUR</p>
          <p class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100">
            {{ number_format($totalAkumulasiMenit / 60, 1) }} Jam</p>
          <p class="text-xs text-gray-500 mt-1">Total {{ $totalAkumulasiMenit }} menit terdeteksi</p>
        </div>
      </div>
      <div
        class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-green-100 text-green-600 flex items-center justify-center shrink-0">
          <iconify-icon icon="lucide:check-circle-2" class="text-2xl" aria-hidden="true"></iconify-icon>
        </div>
        <div>
          <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">SALDO LEMBUR AKTIF</p>
          <p class="text-xl sm:text-2xl font-bold text-green-600">{{ number_format($totalSaldoMenit / 60, 1) }} Jam</p>
          <p class="text-xs text-gray-500 mt-1">Tersedia {{ $totalSaldoMenit }} menit untuk ditransfer</p>
        </div>
      </div>
      <div
        class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
          <iconify-icon icon="lucide:repeat" class="text-2xl" aria-hidden="true"></iconify-icon>
        </div>
        <div>
          <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">LEMBUR DIALOKASIKAN</p>
          <p class="text-xl sm:text-2xl font-bold text-indigo-600">{{ number_format($totalAlokasiMenit / 60, 1) }} Jam</p>
          <p class="text-xs text-gray-500 mt-1">Sebanyak {{ $totalAlokasiMenit }} menit dialihkan</p>
        </div>
      </div>
    </div>

    <!-- Filter -->
    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
      <form x-ref="filterForm" method="GET" action="{{ route('presence.overtime') }}"
        @submit.prevent="submitFilters($el)"
        @expand-search:change="submitFilters($el)"
        @change="if ($event.target.matches('select, input[type=date]')) submitFilters($el)"
        class="p-4 lg:p-5 border-b border-gray-100 dark:border-gray-800 flex flex-col gap-5">
        <div class="flex flex-col lg:flex-row items-stretch lg:items-end gap-4 w-full">
          <div class="shrink-0">
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">Pencarian</label>
            <x-expand-search name="search" :value="request('search', '')" trigger-label="Cari Lembur" placeholder="Cari nama atau username..." />
          </div>

          @can('manage-presence')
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
          @endcan

          <div class="w-full lg:w-[22%]">
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ request('start_date', $startDate->format('Y-m-d')) }}"
              class="w-full px-4 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500 transition text-gray-600 dark:text-gray-300">
          </div>

          <div class="w-full lg:flex-1 flex flex-col sm:flex-row items-start sm:items-end gap-4">
            <div class="w-full sm:flex-1">
              <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">Tanggal Selesai</label>
              <input type="date" name="end_date" value="{{ request('end_date', $endDate->format('Y-m-d')) }}"
                class="w-full px-4 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm outline-none focus:ring-2 focus:ring-telkom-500 transition text-gray-600 dark:text-gray-300">
            </div>

            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
              <x-button type="submit" variant="primary" size="filter">Filter</x-button>
              <x-button variant="ghost" size="filter" href="{{ route('presence.overtime') }}"
                @click.prevent="resetFilters()">Reset</x-button>
              <x-button type="button" variant="secondary" icon="download" title="Export" />
            </div>
          </div>
        </div>
      </form>

      <!-- Info banner -->
      <div data-overtime-date-banner
        class="flex items-center gap-3 px-4 lg:px-5 py-3 bg-red-50/80 dark:bg-red-900/20 text-red-700 dark:text-red-400 text-sm border-b border-red-100 dark:border-red-900/30">
        <iconify-icon icon="lucide:info" class="text-xl shrink-0" aria-hidden="true"></iconify-icon>
        <p>Menampilkan data overtime dari tanggal <strong>{{ $startDate->translatedFormat('j F Y') }}</strong> sampai
          <strong>{{ $endDate->translatedFormat('j F Y') }}</strong>.
        </p>
      </div>
    </div>

    <!-- Overtime Tables with Smart Skeleton Handoff -->
    <div class="relative" @click="handlePaginationClick($event)">
      <div x-show="showSkeleton" x-cloak
        x-transition:enter="transition duration-150 ease-out"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <x-table-skeleton :rows="6" :show-checkbox="false" :columns="$overtimeSkeletonColumns" />
      </div>

      <div x-show="!showSkeleton"
        class="transition-opacity duration-150 ease-out"
        :class="isLoading ? 'opacity-60' : 'opacity-100'">
        <div data-overtime-tables class="space-y-6">
          <!-- Table 1 -->
          <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <div class="p-5 border-b border-gray-100 dark:border-gray-800">
              <h3 class="font-bold text-lg text-gray-900 dark:text-white">Daftar Saldo Lembur Student Staff</h3>
              <p class="text-sm text-gray-500 mt-1">Kelebihan waktu di atas 8 jam per hari yang tercatat otomatis</p>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-sm text-left">
                <thead
                  class="bg-red-50/50 dark:bg-red-900/10 text-telkom-700 dark:text-telkom-400 text-xs font-bold uppercase tracking-wider border-b border-red-100 dark:border-red-900/30">
                  <tr>
                    <th class="px-5 py-4 w-16 text-center">No</th>
                    <th class="px-5 py-4">Nama Student Staff</th>
                    <th class="px-5 py-4">Tanggal Lembur</th>
                    <th class="px-5 py-4">Durasi Lembur</th>
                    <th class="px-5 py-4">Saldo Tersisa</th>
                    <th class="px-5 py-4 text-center">Status</th>
                    <th class="px-5 py-4 text-center">AKSI</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                  @forelse ($saldoLembur as $index => $d)
                    @php $s = $statusMap[$d['status']]; @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                      <td class="px-5 py-4 text-center text-gray-500">{{ ($overtimePaginator->firstItem() ?? 1) + $index }}</td>
                      <td class="px-5 py-4 font-semibold text-gray-900 dark:text-gray-100">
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
                      <td class="px-5 py-4 font-medium text-gray-600 dark:text-gray-400">{{ $d['tgl'] }}</td>
                      <td class="px-5 py-4 tabular-nums">{{ $d['durasi'] }}</td>
                      <td class="px-5 py-4 tabular-nums font-bold text-gray-900 dark:text-gray-100">{{ $d['saldo'] }}</td>
                      <td class="px-5 py-4 text-center">
                        <span
                          class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $s['cls'] }}">{{ $s['label'] }}</span>
                      </td>
                      <td class="px-5 py-4 text-center">
                        <div class="flex items-center justify-center">
                          <x-button type="button" variant="table-primary" icon="repeat"
                            onclick="openAlokasiModal({{ Js::from($d['id']) }}, {{ Js::from($d['user_id']) }}, {{ Js::from($d['nama']) }}, {{ Js::from($d['tgl']) }}, {{ Js::from($d['raw_saldo']) }}, {{ Js::from($d['saldo']) }})"
                            :disabled="$d['raw_saldo'] <= 0">
                            Alihkan Saldo
                          </x-button>
                        </div>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="7" class="px-5 py-10 text-center text-gray-400 text-xs">Belum ada saldo lembur pada filter ini.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            @if ($overtimePaginator->hasPages())
              <div data-pagination class="p-4 border-t border-gray-100 dark:border-gray-800">
                {{ $overtimePaginator->links() }}
              </div>
            @endif
          </div>

          <!-- Table 2 -->
          <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <div class="p-5 border-b border-gray-100 dark:border-gray-800">
              <h3 class="font-bold text-lg text-gray-900 dark:text-white">Riwayat Alokasi & Pengalihan Lembur</h3>
              <p class="text-sm text-gray-500 mt-1">Jejak audit alokasi jam lembur student staff ke presensi hari lain</p>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-sm text-left">
                <thead
                  class="bg-red-50/50 dark:bg-red-900/10 text-telkom-700 dark:text-telkom-400 text-xs font-bold uppercase tracking-wider border-b border-red-100 dark:border-red-900/30">
                  <tr>
                    <th class="px-5 py-4 w-16 text-center">No</th>
                    <th class="px-5 py-4">Nama Student Staff</th>
                    <th class="px-5 py-4">Tanggal Alokasi</th>
                    <th class="px-5 py-4 text-center">Target Presensi</th>
                    <th class="px-5 py-4 text-center">Jumlah Dialihkan</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                  @forelse ($riwayatAlokasi as $index => $r)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                      <td class="px-5 py-4 text-center text-gray-500">{{ ($transferPaginator->firstItem() ?? 1) + $index }}</td>
                      <td class="px-5 py-4 font-semibold text-gray-900 dark:text-gray-100">{{ $r['nama'] }}</td>
                      <td class="px-5 py-4 font-medium text-gray-600 dark:text-gray-400">{{ $r['tgl'] }}</td>
                      <td class="px-5 py-4 tabular-nums text-center font-medium">{{ $r['target'] }}</td>
                      <td class="px-5 py-4 tabular-nums font-semibold text-indigo-600 text-center">{{ $r['jumlah'] }}</td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="5" class="px-5 py-10 text-center text-gray-400 text-xs">Belum ada riwayat alokasi lembur pada filter ini.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            @if ($transferPaginator->hasPages())
              <div data-pagination class="p-4 border-t border-gray-100 dark:border-gray-800">
                {{ $transferPaginator->links() }}
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Modal Alokasi Lembur -->
  <x-modal id="alokasiModal" title="Alokasikan Saldo Lembur" body-class="space-y-4 text-sm">
    <x-slot:header>
      <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
        <iconify-icon icon="lucide:repeat" class="text-xl text-telkom-600" aria-hidden="true"></iconify-icon>
        Alokasikan Saldo Lembur
      </h3>
    </x-slot:header>

    <form method="POST" action="{{ route('presence.overtime.transfer') }}" id="formAlokasiLembur">
      @csrf
      <input type="hidden" name="overtime_id" id="modal_overtime_id">
      
      <div class="space-y-4 text-sm px-1">
        <div>
          <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Student Staff</label>
          <input type="text" id="modal_user_name" disabled
            class="w-full px-4 py-2.5 bg-gray-50 dark:bg-gray-800 text-gray-500 border border-gray-200 dark:border-gray-700 rounded-xl outline-none">
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Sumber Kelebihan Lembur</label>
          <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-900">
            <p class="text-sm text-gray-600 dark:text-gray-400">Tanggal: <strong class="text-gray-900 dark:text-gray-100" id="modal_sumber_tgl"></strong></p>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Saldo Tersedia: <strong class="text-telkom-600" id="modal_sumber_saldo"></strong></p>
          </div>
        </div>

        <div class="flex items-center gap-2 mt-2 w-max">
          <input type="checkbox" name="is_wfh" id="wfhCheck" value="1"
            class="w-4 h-4 text-telkom-600 rounded border-gray-300 focus:ring-telkom-500" onchange="toggleWfhFields()">
          <label for="wfhCheck" class="font-semibold text-gray-700 dark:text-gray-300 cursor-pointer">Alokasikan ke WFH / Tidak Masuk</label>
        </div>

        <!-- Default Fields (If NOT WFH) -->
        <div id="defaultFields" class="space-y-4">
          <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Presensi Hari Target (Kurang dari 8 Jam)</label>
            <select name="presence_id" id="modal_presence_id" onchange="updateTargetInfo()"
              class="w-full px-4 py-2.5 bg-white dark:bg-gray-900 border border-telkom-600 text-gray-900 dark:text-gray-100 rounded-xl outline-none focus:ring-2 focus:ring-telkom-500 transition">
              <option value="">-- Pilih Hari Target --</option>
            </select>
          </div>
          <div id="targetInfoBox" class="hidden p-4 bg-blue-50/50 dark:bg-blue-900/10 rounded-xl text-blue-800 dark:text-blue-300 space-y-1">
            <p>Durasi Asli Target: <strong id="info_durasi"></strong></p>
            <p>Kekurangan Jam: <strong id="info_kurang"></strong></p>
          </div>
        </div>

        <!-- WFH Fields -->
        <div id="wfhFields" class="space-y-4 hidden">
          <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Pilih Hari WFH / Tidak Masuk Kerja</label>
            <select name="tanggal_wfh" id="modal_tanggal_wfh"
              class="w-full px-4 py-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-gray-100 rounded-xl outline-none focus:ring-2 focus:ring-telkom-500 transition">
              <option value="">-- Pilih Hari Tidak Masuk --</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Deskripsi Pekerjaan <span class="text-telkom-600">(wajib)</span></label>
            <textarea name="keterangan_wfh" rows="3" placeholder="Tuliskan deskripsi pekerjaan alokasi..."
              class="w-full px-4 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl outline-none focus:ring-2 focus:ring-telkom-500 transition"></textarea>
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Jumlah Menit yang Dialihkan</label>
          <div class="relative">
            <input type="number" name="durasi_menit" id="modal_durasi_menit" required
              class="w-full px-4 py-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl outline-none focus:ring-2 focus:ring-telkom-500 transition pr-16 text-gray-900 dark:text-gray-100">
            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Menit</span>
          </div>
          <div class="flex justify-between items-center mt-2 text-xs">
            <span class="text-gray-500" id="modal_durasi_format">Setara dengan: 0 Menit</span>
            <x-button type="button" variant="table-primary" size="sm" onclick="setMaksimal()">Set Maksimal</x-button>
          </div>
        </div>
      </div>
      
      <div class="mt-8 flex items-center gap-3 w-full">
        <x-button type="button" variant="secondary" size="md" onclick="closeAlokasiModal()" class="flex-1">
          Batal
        </x-button>
        <x-button type="submit" variant="primary" size="md" class="flex-1">
          Proses Alokasi
        </x-button>
      </div>
    </form>
  </x-modal>

  <script>
    const eligiblePresences = @json($eligiblePresences);
    const absentDays = @json($absentDays);
    let currentSaldo = 0;
    
    function formatMenit(menit) {
        let jam = Math.floor(menit / 60);
        let sisa = menit % 60;
        return `${jam} Jam ${sisa} Menit`;
    }

    function openAlokasiModal(id, userId, userName, tgl, rawSaldo, strSaldo) {
      document.getElementById('modal_overtime_id').value = id;
      document.getElementById('modal_user_name').value = userName;
      document.getElementById('modal_sumber_tgl').textContent = tgl;
      document.getElementById('modal_sumber_saldo').textContent = strSaldo;
      currentSaldo = rawSaldo;
      
      const presenceSelect = document.getElementById('modal_presence_id');
      presenceSelect.innerHTML = '<option value="">-- Pilih Hari Target --</option>';
      
      if (eligiblePresences[userId]) {
        eligiblePresences[userId].forEach(p => {
          let option = document.createElement('option');
          option.value = p.id;
          option.text = `${p.tanggal} (Kurang ${p.kurang_format})`;
          option.dataset.durasi = p.durasi;
          option.dataset.kurang = p.kurang_menit;
          option.dataset.kurangFormat = p.kurang_format;
          presenceSelect.appendChild(option);
        });
      }

      // Populate WFH select
      const absentSelect = document.getElementById('modal_tanggal_wfh');
      absentSelect.innerHTML = '<option value="">-- Pilih Hari Tidak Masuk --</option>';
      if (absentDays[userId]) {
        absentDays[userId].forEach(d => {
          let option = document.createElement('option');
          option.value = d.val;
          option.text = d.label;
          absentSelect.appendChild(option);
        });
      }
      
      document.getElementById('modal_durasi_menit').value = '';
      document.getElementById('modal_durasi_format').textContent = 'Setara dengan: 0 Menit';
      updateTargetInfo();
      openModal('alokasiModal');
    }

    document.getElementById('modal_durasi_menit').addEventListener('input', function() {
        let val = parseInt(this.value) || 0;
        if(val > currentSaldo) {
            this.value = currentSaldo;
            val = currentSaldo;
        }
        
        if(document.getElementById('wfhCheck').checked) {
            let maxWfh = Math.min(240, currentSaldo);
            if(val > maxWfh) {
                this.value = maxWfh;
                val = maxWfh;
            }
        } else {
            let select = document.getElementById('modal_presence_id');
            if (select.selectedIndex > 0) {
                let option = select.options[select.selectedIndex];
                let kurang = parseInt(option.dataset.kurang) || 0;
                if(val > kurang) {
                    this.value = kurang;
                    val = kurang;
                }
            }
        }
        
        document.getElementById('modal_durasi_format').textContent = 'Setara dengan: ' + formatMenit(val);
    });

    function setMaksimal() {
        let val = currentSaldo;
        
        if(document.getElementById('wfhCheck').checked) {
            val = Math.min(240, currentSaldo);
        } else {
            let select = document.getElementById('modal_presence_id');
            if (select.selectedIndex > 0) {
                let option = select.options[select.selectedIndex];
                let kurang = parseInt(option.dataset.kurang) || 0;
                if(val > kurang) {
                    val = kurang;
                }
            } else {
                window.appSwal('Pilih hari target terlebih dahulu agar durasi kekurangan jam kerja dapat dihitung otomatis.', {
                    icon: 'warning',
                    title: 'Hari target belum dipilih'
                });
                return;
            }
        }
        
        let input = document.getElementById('modal_durasi_menit');
        input.value = val;
        // Trigger event listener manually
        input.dispatchEvent(new Event('input'));
    }

    function updateTargetInfo() {
        let select = document.getElementById('modal_presence_id');
        let infoBox = document.getElementById('targetInfoBox');
        
        if (select.selectedIndex > 0) {
            let option = select.options[select.selectedIndex];
            document.getElementById('info_durasi').textContent = option.dataset.durasi;
            document.getElementById('info_kurang').textContent = option.dataset.kurangFormat;
            infoBox.classList.remove('hidden');
        } else {
            infoBox.classList.add('hidden');
        }
    }

    function closeAlokasiModal() {
      closeModal('alokasiModal');
    }

    function toggleWfhFields() {
      const check = document.getElementById('wfhCheck').checked;
      const defFields = document.getElementById('defaultFields');
      const wfhFields = document.getElementById('wfhFields');
      const presenceSelect = document.getElementById('modal_presence_id');
      const absentSelect = document.getElementById('modal_tanggal_wfh');

      if (check) {
        defFields.classList.add('hidden');
        wfhFields.classList.remove('hidden');
        presenceSelect.removeAttribute('required');
        absentSelect.setAttribute('required', 'required');
      } else {
        defFields.classList.remove('hidden');
        wfhFields.classList.add('hidden');
        presenceSelect.setAttribute('required', 'required');
        absentSelect.removeAttribute('required');
      }
      
      // Reset input duration
      const input = document.getElementById('modal_durasi_menit');
      input.value = '';
      document.getElementById('modal_durasi_format').textContent = 'Setara dengan: 0 Menit';
    }
  </script>
@endsection
