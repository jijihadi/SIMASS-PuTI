<div data-noc-tabs class="flex items-center gap-2 overflow-x-auto pb-1 text-xs font-semibold">
    @php
        $tabList = [
            'all' => ['label' => 'Semua Antrean Aktif', 'count' => $counts['all']],
            'my_tasks' => ['label' => 'Tugas Saya', 'count' => $counts['my_tasks']],
            'unassigned' => ['label' => 'Belum Ditugaskan', 'count' => $counts['unassigned']],
            'open' => ['label' => 'Diterima', 'count' => $counts['open']],
            'in_progress' => ['label' => 'Sedang Dikerjakan', 'count' => $counts['in_progress']],
            'redirected' => ['label' => 'Dialihkan ke Pusat', 'count' => $counts['redirected']],
            'failed' => ['label' => 'Gagal Ditangani', 'count' => $counts['failed']],
            'finished' => ['label' => 'Selesai', 'count' => $counts['finished']],
            'canceled' => ['label' => 'Dibatalkan', 'count' => $counts['canceled']],
        ];
    @endphp

    @foreach ($tabList as $key => $meta)
        @php
            $isZeroDuringSearch = ($search ?? '') !== '' && (int) $meta['count'] === 0 && $tab !== $key;
        @endphp
        <a href="{{ route('ticket.tasks', array_filter(['tab' => $key, 'search' => $search ?: null])) }}"
            @click.prevent="selectTaskTab(@js($key))"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl whitespace-nowrap transition {{ $tab === $key ? 'bg-telkom-600 text-white shadow-sm' : 'bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-800 hover:bg-gray-50' }} {{ $isZeroDuringSearch ? 'opacity-45' : '' }}">
            <span>{{ $meta['label'] }}</span>
            <span
                class="px-2 py-0.5 rounded-full text-[10px] {{ $tab === $key ? 'bg-white/20 text-white' : (($search ?? '') !== '' && (int) $meta['count'] > 0 ? 'bg-telkom-100 text-telkom-700 dark:bg-telkom-950/60 dark:text-telkom-300 font-bold' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400') }}">
                {{ $meta['count'] }}
            </span>
        </a>
    @endforeach
</div>
