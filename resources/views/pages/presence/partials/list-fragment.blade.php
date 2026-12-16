{{-- Date range info banner --}}
<div data-presence-date-banner
    class="flex items-center gap-3 px-4 py-3 bg-red-50/80 dark:bg-red-900/20 text-red-700 dark:text-red-400 rounded-xl text-sm border border-red-100 dark:border-red-900/30">
    <iconify-icon icon="lucide:info" class="text-xl shrink-0" aria-hidden="true"></iconify-icon>
    <p>Menampilkan data presensi dari tanggal <strong>{{ \Carbon\Carbon::parse($startDate)->translatedFormat('j F Y') }}</strong> sampai <strong>{{ \Carbon\Carbon::parse($endDate)->translatedFormat('j F Y') }}</strong>.</p>
</div>

{{-- Table card --}}
<div data-presence-list-card class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
    {{-- Table header / title --}}
    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between gap-3">
        <div>
            <h2 class="font-bold text-base text-gray-900 dark:text-gray-100">Daftar Presensi Student Staff</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Riwayat presensi berdasarkan rentang tanggal yang dipilih</p>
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
            <thead class="bg-red-50/50 dark:bg-red-900/10 text-telkom-700 dark:text-telkom-400 text-xs font-bold uppercase tracking-wider border-b border-red-100 dark:border-red-900/30">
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
                    <tr class="border-b border-gray-50 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                        <td class="px-5 py-3.5 text-center text-gray-500">{{ ($presences->firstItem() ?? 1) + $index }}</td>
                        <td class="px-5 py-3.5 font-semibold text-gray-900 dark:text-gray-100">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-red-100 dark:bg-red-900/30 text-telkom-600 dark:text-telkom-400 flex items-center justify-center font-bold text-xs uppercase shrink-0">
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
                            <span class="text-green-600">{{ $d['cin'] }}</span> <span class="text-gray-400">-</span> <span class="text-telkom-600">{{ $d['cout'] }}</span>
                        </td>
                        <td class="px-5 py-3.5 tabular-nums font-semibold text-green-600">{{ $d['durasi'] }}</td>
                        <td class="px-5 py-3.5 text-center">
                            <div class="inline-flex items-center justify-center gap-1.5">
                                @if (! $d['is_lengkap'] && Auth::id() === $d['user_id'] && ! empty($d['raw_cout']))
                                    <x-button type="button" variant="table-amber"
                                        onclick="openLengkapiModal({{ Js::from($d['id']) }}, {{ Js::from($d['raw_cin']) }}, {{ Js::from($d['raw_cout']) }}, {{ Js::from($d['raw_pekerjaan'] ?? '') }})"
                                        title="Lengkapi Presensi">Lengkapi</x-button>
                                @endif

                                <x-button type="button" variant="table" icon="eye"
                                    onclick="openProofModal({{ Js::from($d['nama'] ?? '') }}, {{ Js::from($d['tgl']) }}, {{ Js::from($d['cin']) }}, {{ Js::from($d['pekerjaan'] ?? '') }}, {{ Js::from($d['foto'] ?? '') }})"
                                    title="Lihat Bukti">
                                    Bukti
                                </x-button>

                                @if (Auth::id() === $d['user_id'] || Auth::user()->can('manage-presence'))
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
                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $s['cls'] }}">{{ $s['label'] }}</span>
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
                    @if (! $d['is_lengkap'] && Auth::id() === $d['user_id'] && ! empty($d['raw_cout']))
                        <x-button type="button" variant="table-amber" size="table" icon="pencil"
                            onclick="openLengkapiModal({{ Js::from($d['id']) }}, {{ Js::from($d['raw_cin']) }}, {{ Js::from($d['raw_cout']) }}, {{ Js::from($d['raw_pekerjaan'] ?? '') }})"
                            title="Lengkapi" aria-label="Lengkapi" class="!p-2" />
                    @endif
                    @if (Auth::id() === $d['user_id'] || Auth::user()->can('manage-presence'))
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
