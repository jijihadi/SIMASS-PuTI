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

        @include('pages.presence.partials.date-banner')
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
        @include('pages.presence.partials.list-card')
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
