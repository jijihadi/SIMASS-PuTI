<div data-ticket-index-table-card>
    @if ($recentTickets->isEmpty())
        <div class="p-12 text-center">
            <div
                class="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-gray-400 mx-auto mb-3">
                <iconify-icon icon="lucide:inbox" class="text-2xl" aria-hidden="true"></iconify-icon>
            </div>
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                @if (request()->filled('search'))
                    Tidak ada tiket yang cocok dengan pencarian Anda.
                @else
                    Belum ada tiket bantuan yang tercatat.
                @endif
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                @if (request()->filled('search'))
                    Coba kata kunci lain seperti nomor tiket, judul kendala, atau nama pelapor.
                @else
                    Jika Anda mengalami kendala teknis, silakan buat tiket baru.
                @endif
            </p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead
                    class="bg-gray-50 dark:bg-gray-800/60 text-gray-600 dark:text-gray-400 text-xs font-semibold uppercase">
                    <tr>
                        <th class="px-6 py-3.5">No. Tiket</th>
                        <th class="px-6 py-3.5">Judul Kendala</th>
                        <th class="px-6 py-3.5">Kategori Layanan</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Teknisi</th>
                        <th class="px-6 py-3.5">Waktu Lapor</th>
                        <th class="px-6 py-3.5 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-700 dark:text-gray-300">
                    @foreach ($recentTickets as $ticket)
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-850/50 transition">
                            <td class="px-6 py-4 font-mono font-bold text-xs text-telkom-600 dark:text-telkom-400 whitespace-nowrap">
                                {{ $ticket->ticket_number }}
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-semibold text-gray-900 dark:text-white line-clamp-1">
                                    {{ $ticket->title }}</p>
                                @if ($ticket->location)
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 flex items-center gap-1">
                                        <iconify-icon icon="lucide:map-pin" class="text-xs" aria-hidden="true"></iconify-icon> {{ $ticket->location }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                    {{ $ticket->service_item }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $badgeStyles = [
                                        'blue' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-900',
                                        'amber' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-900',
                                        'purple' => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-400 dark:border-purple-900',
                                        'orange' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-400 dark:border-orange-900',
                                        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-900',
                                        'rose' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-900',
                                        'gray' => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700',
                                    ];
                                    $badgeStyle = $badgeStyles[$ticket->user_status_color] ?? $badgeStyles['gray'];
                                @endphp
                                <span
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badgeStyle }}">
                                    {{ $ticket->user_status_label }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                {{ $ticket->assignee?->name ?? 'Menunggu Staf' }}
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-500 whitespace-nowrap">
                                {{ $ticket->created_at->diffForHumans() }}
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <x-button variant="table" icon="arrow-right"
                                        href="{{ route('ticket.show', $ticket) }}">
                                        Buka Detail
                                    </x-button>
                                    <x-action-menu label="Aksi tiket {{ $ticket->ticket_number }}" width="w-48">
                                        <a href="{{ route('ticket.show', $ticket) }}" role="menuitem"
                                            class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                            <iconify-icon icon="lucide:eye" class="text-sm text-telkom-600 shrink-0" aria-hidden="true"></iconify-icon>
                                            <span>Buka Detail Tiket</span>
                                        </a>
                                        <button type="button" role="menuitem"
                                            onclick="navigator.clipboard?.writeText({{ Js::from($ticket->ticket_number) }}); if (window.showToast) window.showToast('No. tiket {{ $ticket->ticket_number }} disalin.', 'success');"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-left text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                            <iconify-icon icon="lucide:copy" class="text-sm text-gray-400 shrink-0" aria-hidden="true"></iconify-icon>
                                            <span>Salin No. Tiket</span>
                                        </button>
                                    </x-action-menu>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($recentTickets->hasPages())
            <div data-pagination class="p-4 border-t border-gray-100 dark:border-gray-800">
                {{ $recentTickets->links() }}
            </div>
        @endif
    @endif
</div>
