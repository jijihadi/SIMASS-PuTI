@extends('layouts.app-layout')

@section('title', 'Student Staff')
@section('subtitle', 'Kelola data keanggotaan dan presensi wajah student staff PuTI')
@section('content')
  @if (session('status'))
    <div class="p-4 mb-4 text-sm text-green-800 rounded-2xl bg-green-50 dark:bg-green-900/30 dark:text-green-400 border border-green-100 dark:border-green-800/30">
      {{ session('status') }}
    </div>
  @endif

  @if ($errors->any())
    <div class="p-4 mb-4 text-sm text-red-800 rounded-2xl bg-red-50 dark:bg-red-900/30 dark:text-red-400 border border-red-100 dark:border-red-800/30">
      <ul class="list-disc pl-5 space-y-1">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <!-- ============ VIEW: STUDENT STAFF ============ -->
  <section id="view-student-staff" class="view space-y-6">
    <!-- Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 lg:gap-4">
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 lg:p-5 card-hover">
        <div class="flex items-center justify-between">
          <div class="w-10 h-10 rounded-xl bg-telkom-100 dark:bg-telkom-900/30 flex items-center justify-center">
            <iconify-icon icon="lucide:users" class="text-xl text-telkom-600 dark:text-telkom-400" aria-hidden="true"></iconify-icon>
          </div>
          <span class="text-xs font-semibold text-telkom-600">Total</span>
        </div>
        <p class="mt-3 text-2xl lg:text-3xl font-bold">{{ $totalStudentStaff }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Total Student Staff</p>
      </div>

      <div
        class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 lg:p-5 card-hover">
        <div class="flex items-center justify-between">
          <div class="w-10 h-10 rounded-xl bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
            <iconify-icon icon="lucide:check-circle" class="text-xl text-green-600 dark:text-green-400" aria-hidden="true"></iconify-icon>
          </div>
          <span class="text-xs font-semibold text-green-600">{{ $activePercentage }}%</span>
        </div>
        <p class="mt-3 text-2xl lg:text-3xl font-bold">{{ $activeCount }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Status Aktif</p>
      </div>

      <div
        class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 lg:p-5 card-hover">
        <div class="flex items-center justify-between">
          <div class="w-10 h-10 rounded-xl bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
            <iconify-icon icon="lucide:scan-face" class="text-xl text-purple-600 dark:text-purple-400" aria-hidden="true"></iconify-icon>
          </div>
          <span class="text-xs font-semibold text-purple-600">Registered</span>
        </div>
        <p class="mt-3 text-2xl lg:text-3xl font-bold">{{ $totalFaceRegistered }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Presensi Wajah Terdaftar</p>
      </div>

      <div
        class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 lg:p-5 card-hover">
        <div class="flex items-center justify-between">
          <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
            <iconify-icon icon="lucide:users" class="text-xl text-blue-600 dark:text-blue-400" aria-hidden="true"></iconify-icon>
          </div>
          <span class="text-xs font-semibold text-blue-600">Staff</span>
        </div>
        <p class="mt-3 text-2xl lg:text-3xl font-bold">{{ $totalStaff }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Total Staff</p>
      </div>
    </div>

    <!-- Main Table Card -->
    <div
      class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
      <!-- Filter Bar -->
      <div
        class="p-4 lg:p-5 border-b border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 flex-1 min-w-0">
          <form method="GET" action="{{ route('presence.student-staff') }}"
            x-data
            @expand-search:change="$el.submit()"
            class="flex items-center gap-2">
            @if($statusFilter !== 'all')
              <input type="hidden" name="status" value="{{ $statusFilter }}">
            @endif
            <x-expand-search name="search" :value="$search" trigger-label="Cari Staf" placeholder="Cari nama, NIM, atau email..." />
            @if($search)
              <x-button variant="ghost" size="sm" href="{{ route('presence.student-staff', ['status' => $statusFilter]) }}">
                Reset
              </x-button>
            @endif
          </form>

          <!-- Status Filter Tabs -->
          <div class="flex items-center gap-1 p-1 bg-gray-100 dark:bg-gray-800 rounded-xl text-xs">
            <a href="{{ route('presence.student-staff', array_filter(['search' => $search, 'status' => 'all'])) }}"
              class="px-3 py-1.5 rounded-lg font-medium transition {{ $statusFilter === 'all' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-xs font-semibold' : 'text-gray-500 hover:text-gray-900 dark:hover:text-white' }}">
              Semua
            </a>
            <a href="{{ route('presence.student-staff', array_filter(['search' => $search, 'status' => 'active'])) }}"
              class="px-3 py-1.5 rounded-lg font-medium transition {{ $statusFilter === 'active' ? 'bg-white dark:bg-gray-700 text-emerald-700 dark:text-emerald-400 shadow-xs font-semibold' : 'text-gray-500 hover:text-gray-900 dark:hover:text-white' }}">
              Aktif ({{ $activeStaffCount }})
            </a>
            <a href="{{ route('presence.student-staff', array_filter(['search' => $search, 'status' => 'inactive'])) }}"
              class="px-3 py-1.5 rounded-lg font-medium transition {{ $statusFilter === 'inactive' ? 'bg-white dark:bg-gray-700 text-rose-700 dark:text-rose-400 shadow-xs font-semibold' : 'text-gray-500 hover:text-gray-900 dark:hover:text-white' }}">
              Nonaktif ({{ $inactiveStaffCount }})
            </a>
          </div>
        </div>

        <x-button variant="primary" icon="user-plus" onclick="openTambahStaffModal()">
          Tambah Staff
        </x-button>
      </div>

      <!-- Table (Desktop View) -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-500 dark:text-gray-400 text-xs uppercase">
            <tr>
              <th class="px-5 py-3.5 text-left font-semibold">Foto & Profile</th>
              <th class="px-5 py-3.5 text-left font-semibold">Jabatan</th>
              <th class="px-5 py-3.5 text-left font-semibold">Kategori</th>
              <th class="px-5 py-3.5 text-left font-semibold">Status</th>
              <th class="px-5 py-3.5 text-left font-semibold">Presensi Wajah</th>
              <th class="px-5 py-3.5 text-center font-semibold">AKSI</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            @foreach ($staffList as $staff)
              <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                <!-- Foto Profile & Nama -->
                <td class="px-5 py-4">
                  <div class="flex items-center gap-3">
                    @php
                      $words = explode(' ', $staff['name']);
                      $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                    @endphp
                    <div class="w-10 h-10 rounded-full bg-telkom-100 dark:bg-telkom-900/30 text-telkom-600 flex items-center justify-center font-bold text-sm uppercase shrink-0 ring-2 ring-gray-100 dark:ring-gray-800">
                      {{ $initials }}
                    </div>
                    <div>
                      <p class="font-semibold text-gray-900 dark:text-gray-100 leading-tight">{{ $staff['name'] }}</p>
                    </div>
                  </div>
                </td>

                <!-- Jabatan -->
                <td class="px-5 py-4">
                  @if ($staff['role'] === 'Web Developer')
                    <span
                      class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                      <iconify-icon icon="lucide:code" class="text-sm" aria-hidden="true"></iconify-icon>
                      {{ $staff['role'] }}
                    </span>
                  @else
                    <span
                      class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold rounded-full bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400">
                      <iconify-icon icon="lucide:palette" class="text-sm" aria-hidden="true"></iconify-icon>
                      {{ $staff['role'] }}
                    </span>
                  @endif
                </td>

                <!-- Kategori -->
                <td class="px-5 py-4">
                  @if ($staff['type'] === 'Student Staff')
                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                      Student Staff
                    </span>
                  @else
                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                      Staf
                    </span>
                  @endif
                </td>

                <!-- Status Akun -->
                <td class="px-5 py-4">
                  <form action="{{ route('presence.student-staff.toggle-status', $staff['id']) }}" method="POST" class="inline-flex items-center">
                    @csrf
                    @method('PATCH')
                    <x-status-toggle mode="submit" :checked="(bool) $staff['is_active']" title="Klik untuk ubah status" />
                  </form>
                </td>

                <!-- Presensi Wajah -->
                <td class="px-5 py-4">
                  @if ($staff['face_registered'])
                    <span
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                      <iconify-icon icon="lucide:scan-face" class="text-sm" aria-hidden="true"></iconify-icon>
                      Terdaftar
                    </span>
                  @else
                    <span
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                      <iconify-icon icon="lucide:alert-circle" class="text-sm" aria-hidden="true"></iconify-icon>
                      Belum Terdaftar
                    </span>
                  @endif
                </td>

                <!-- Aksi -->
                <td class="px-5 py-4 text-center">
                  <div class="inline-flex items-center justify-center gap-1.5">
                    <x-button variant="table" icon="pencil"
                      onclick="openEditStaffModal({{ Js::from($staff['id']) }}, {{ Js::from($staff['name']) }}, {{ Js::from($staff['username']) }}, {{ Js::from($staff['nim']) }}, {{ Js::from($staff['phone']) }}, {{ Js::from($staff['role']) }}, {{ Js::from($staff['email']) }}, {{ Js::from($staff['type']) }}, {{ Js::from((bool) $staff['is_active']) }})"
                      title="Edit Staff">
                      Edit
                    </x-button>
                    <x-action-menu label="Aksi staf {{ $staff['name'] }}" width="w-44">
                      <button type="button" role="menuitem"
                        onclick="confirmDelete({{ Js::from(route('presence.student-staff.destroy', $staff['id'])) }}, {{ Js::from($staff['name']) }})"
                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-left text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition font-semibold">
                        <iconify-icon icon="lucide:trash-2" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
                        <span>Hapus Staff</span>
                      </button>
                    </x-action-menu>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <!-- Card List (Mobile View) -->
      <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-800">
        @foreach ($staffList as $staff)
          <div class="p-4 space-y-3">
            <div class="flex items-center gap-3">
              @php
                $words = explode(' ', $staff['name']);
                $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
              @endphp
              <div class="w-12 h-12 rounded-full bg-telkom-100 dark:bg-telkom-900/30 text-telkom-600 flex items-center justify-center font-bold text-base uppercase shrink-0 ring-2 ring-gray-100 dark:ring-gray-800">
                {{ $initials }}
              </div>
              <div class="flex-1 min-w-0">
                <p class="font-semibold text-sm truncate">{{ $staff['name'] }}</p>
              </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs pt-1">
              <div>
                <p class="text-gray-400">Jabatan</p>
                <p class="font-medium text-gray-700 dark:text-gray-300 mt-0.5 truncate">{{ $staff['role'] }}</p>
              </div>
              <div>
                <p class="text-gray-400">Kategori</p>
                <p class="font-medium text-gray-700 dark:text-gray-300 mt-0.5 truncate">{{ $staff['type'] }}</p>
              </div>
              <div>
                <p class="text-gray-400">Status</p>
                <form action="{{ route('presence.student-staff.toggle-status', $staff['id']) }}" method="POST" class="mt-0.5 inline-flex items-center">
                  @csrf
                  @method('PATCH')
                  <x-status-toggle mode="submit" :checked="(bool) $staff['is_active']" title="Klik untuk ubah status" />
                </form>
              </div>
              <div>
                <p class="text-gray-400">Presensi Wajah</p>
                @if ($staff['face_registered'])
                  <p class="font-medium text-green-600 dark:text-green-400 mt-0.5">Terdaftar</p>
                @else
                  <p class="font-medium text-amber-600 dark:text-amber-400 mt-0.5">Belum</p>
                @endif
              </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
              <x-button variant="table" icon="pencil"
                onclick="openEditStaffModal({{ Js::from($staff['id']) }}, {{ Js::from($staff['name']) }}, {{ Js::from($staff['username']) }}, {{ Js::from($staff['nim']) }}, {{ Js::from($staff['phone']) }}, {{ Js::from($staff['role']) }}, {{ Js::from($staff['email']) }}, {{ Js::from($staff['type']) }}, {{ Js::from((bool) $staff['is_active']) }})"
                title="Edit Staff">
                Edit
              </x-button>
              <x-button variant="table-danger" icon="trash-2"
                onclick="confirmDelete({{ Js::from(route('presence.student-staff.destroy', $staff['id'])) }}, {{ Js::from($staff['name']) }})"
                title="Hapus Staff">
                Hapus
              </x-button>
            </div>
          </div>
        @endforeach
      </div>

      <!-- Pagination -->
      <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm">
        <p class="text-gray-500 text-xs sm:text-sm">
          Menampilkan {{ $paginator->firstItem() ?? 0 }} - {{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }} Staff
        </p>
        @if ($paginator->hasPages())
          <div class="flex gap-1">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
              <button disabled class="w-8 h-8 rounded-lg border border-gray-200 dark:border-gray-700 flex items-center justify-center text-gray-300 dark:text-gray-600 cursor-not-allowed">
                <iconify-icon icon="lucide:chevron-left" class="text-base" aria-hidden="true"></iconify-icon>
              </button>
            @else
              <a href="{{ $paginator->previousPageUrl() }}" class="w-8 h-8 rounded-lg border border-gray-200 dark:border-gray-700 flex items-center justify-center hover:bg-gray-50 dark:hover:bg-gray-800 text-gray-700 dark:text-gray-300">
                <iconify-icon icon="lucide:chevron-left" class="text-base" aria-hidden="true"></iconify-icon>
              </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
              @if ($page == $paginator->currentPage())
                <button class="w-8 h-8 rounded-lg gradient-telkom text-white flex items-center justify-center font-semibold text-xs">{{ $page }}</button>
              @else
                <a href="{{ $url }}" class="w-8 h-8 rounded-lg border border-gray-200 dark:border-gray-700 flex items-center justify-center hover:bg-gray-50 dark:hover:bg-gray-800 text-gray-700 dark:text-gray-300 font-semibold text-xs">{{ $page }}</a>
              @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
              <a href="{{ $paginator->nextPageUrl() }}" class="w-8 h-8 rounded-lg border border-gray-200 dark:border-gray-700 flex items-center justify-center hover:bg-gray-50 dark:hover:bg-gray-800 text-gray-700 dark:text-gray-300">
                <iconify-icon icon="lucide:chevron-right" class="text-base" aria-hidden="true"></iconify-icon>
              </a>
            @else
              <button disabled class="w-8 h-8 rounded-lg border border-gray-200 dark:border-gray-700 flex items-center justify-center text-gray-300 dark:text-gray-600 cursor-not-allowed">
                <iconify-icon icon="lucide:chevron-right" class="text-base" aria-hidden="true"></iconify-icon>
              </button>
            @endif
          </div>
        @endif
      </div>
    </div>
  </section>

  <!-- Modal Tambah Staff -->
  <x-modal id="tambahStaffModal" size="sm" title="Tambah Staff">
    <form method="POST" action="{{ route('presence.student-staff.store') }}" class="space-y-4">
      @csrf
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Nama Lengkap</label>
        <input type="text" name="name" required placeholder="Nama Lengkap"
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Username (NIM / NIP)</label>
        <input type="text" name="username" required placeholder="username"
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">NIM / NIP</label>
        <input type="text" name="nim" placeholder="NIM / NIP"
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">No. WA / Telepon</label>
        <input type="text" name="phone" placeholder="No. WA / Telepon"
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Jabatan / Posisi</label>
        <input type="text" name="position" required placeholder="Jabatan / Posisi"
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Email</label>
        <input type="email" name="email" required placeholder="email@domain.com"
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Kategori Akun</label>
        <select name="type" required
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
          <option value="Student Staff">Student Staff</option>
          <option value="Staf">Staf</option>
        </select>
      </div>
      <div class="pt-1">
        <x-status-toggle name="is_active" id="create_is_active" :checked="true" label="Akun Aktif" />
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Password</label>
        <input type="password" name="password" placeholder="Default: password"
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div class="pt-2">
        <x-button type="submit" variant="primary" size="lg" class="w-full">
          Tambah Staff
        </x-button>
      </div>
    </form>
  </x-modal>

  <!-- Modal Edit Staff -->
  <x-modal id="editStaffModal" size="sm" title="Edit Staff">
    <form id="editStaffForm" method="POST" class="space-y-4">
      @csrf
      @method('PUT')
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Nama Lengkap</label>
        <input type="text" id="edit_name" name="name" required
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Username (NIM / NIP)</label>
        <input type="text" id="edit_username" name="username" required
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">NIM / NIP</label>
        <input type="text" id="edit_nim" name="nim"
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">No. WA / Telepon</label>
        <input type="text" id="edit_phone" name="phone"
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Jabatan / Posisi</label>
        <input type="text" id="edit_position" name="position" required
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Email</label>
        <input type="email" id="edit_email" name="email" required
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Kategori Akun</label>
        <select id="edit_type" name="type" required
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
          <option value="Student Staff">Student Staff</option>
          <option value="Staf">Staf</option>
        </select>
      </div>
      <div class="pt-1">
        <x-status-toggle name="is_active" id="edit_is_active" label="Akun Aktif" />
      </div>
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Password Baru (Kosongkan jika tidak diubah)</label>
        <input type="password" name="password" autocomplete="new-password"
          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500">
      </div>
      <div class="pt-2">
        <x-button type="submit" variant="primary" size="lg" class="w-full">
          Simpan Perubahan
        </x-button>
      </div>
    </form>
  </x-modal>
@endsection

@push('scripts')
  <script>
    function openTambahStaffModal() {
      openModal('tambahStaffModal');
    }

    function openEditStaffModal(id, name, username, nim, phone, position, email, type, isActive) {
      document.getElementById('editStaffForm').action = `/presence/student-staff/${id}`;
      document.getElementById('edit_name').value = name;
      document.getElementById('edit_username').value = username;
      document.getElementById('edit_nim').value = nim;
      document.getElementById('edit_phone').value = phone;
      document.getElementById('edit_position').value = position;
      document.getElementById('edit_email').value = email;
      document.getElementById('edit_type').value = type;
      document.getElementById('edit_is_active').checked = Boolean(isActive);
      openModal('editStaffModal');
    }
  </script>
@endpush
