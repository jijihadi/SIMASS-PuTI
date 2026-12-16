<div data-overtime-date-banner
    class="flex items-center gap-3 px-4 lg:px-5 py-3 bg-red-50/80 dark:bg-red-900/20 text-red-700 dark:text-red-400 text-sm border-b border-red-100 dark:border-red-900/30">
    <iconify-icon icon="lucide:info" class="text-xl shrink-0" aria-hidden="true"></iconify-icon>
    <p>Menampilkan data overtime dari tanggal <strong>{{ $startDate->translatedFormat('j F Y') }}</strong> sampai
        <strong>{{ $endDate->translatedFormat('j F Y') }}</strong>.
    </p>
</div>

<div data-overtime-tables class="space-y-6">
    <!-- Table 1 -->
    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="p-5 border-b border-gray-100 dark:border-gray-800">
            <h3 class="font-bold text-lg text-gray-900 dark:text-white">Daftar Saldo Lembur Student Staff</h3>
            <p class="text-sm text-gray-500 mt-1">Kelebihan waktu di atas 8 jam per hari yang tercatat otomatis</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-red-50/50 dark:bg-red-900/10 text-telkom-700 dark:text-telkom-400 text-xs font-bold uppercase tracking-wider border-b border-red-100 dark:border-red-900/30">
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
                            <td class="px-5 py-4 font-medium text-gray-600 dark:text-gray-400">{{ $d['tgl'] }}</td>
                            <td class="px-5 py-4 tabular-nums">{{ $d['durasi'] }}</td>
                            <td class="px-5 py-4 tabular-nums font-bold text-gray-900 dark:text-gray-100">{{ $d['saldo'] }}</td>
                            <td class="px-5 py-4 text-center">
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $s['cls'] }}">{{ $s['label'] }}</span>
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
            <h3 class="font-bold text-lg text-gray-900 dark:text-white">Riwayat Alokasi &amp; Pengalihan Lembur</h3>
            <p class="text-sm text-gray-500 mt-1">Jejak audit alokasi jam lembur student staff ke presensi hari lain</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-red-50/50 dark:bg-red-900/10 text-telkom-700 dark:text-telkom-400 text-xs font-bold uppercase tracking-wider border-b border-red-100 dark:border-red-900/30">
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
