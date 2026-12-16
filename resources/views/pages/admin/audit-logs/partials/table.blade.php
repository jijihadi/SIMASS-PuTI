<div data-audit-table-card class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 font-bold uppercase border-b border-gray-200 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3.5">Waktu</th>
                    <th class="px-5 py-3.5">Aktor</th>
                    <th class="px-5 py-3.5">Aksi</th>
                    <th class="px-5 py-3.5">Target Model</th>
                    <th class="px-5 py-3.5">Perubahan Nilai</th>
                    <th class="px-5 py-3.5">IP Address</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($logs as $log)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/20">
                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 font-mono text-[11px]">
                            {{ $log->created_at ? $log->created_at->translatedFormat('j F Y, H:i:s') : '-' }}
                        </td>
                        <td class="px-5 py-3.5 font-semibold text-gray-900 dark:text-white whitespace-nowrap">
                            {{ $log->user?->name ?? 'System / Anonymous' }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold
                                {{ str_contains($log->action, 'delete') || str_contains($log->action, 'deactivate') ? 'bg-red-50 text-red-700 dark:bg-red-950 dark:text-red-400' : (str_contains($log->action, 'create') || str_contains($log->action, 'activate') ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400' : 'bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-400') }}">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-[11px] whitespace-nowrap">
                            {{ class_basename($log->model_type) }} #{{ $log->model_id }}
                        </td>
                        <td class="px-5 py-3.5 max-w-xs truncate text-[11px] font-mono text-gray-500">
                            @if ($log->new_values)
                                <code>{{ json_encode($log->new_values) }}</code>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 font-mono text-[11px] text-gray-500 whitespace-nowrap">
                            {{ $log->ip_address ?? '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-center text-gray-400">
                            Belum ada riwayat audit log tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($logs->hasPages())
        <div data-pagination class="p-4 border-t border-gray-100 dark:border-gray-800">
            {{ $logs->links() }}
        </div>
    @endif
</div>
