<div data-maintenance-single-list class="space-y-4">
    @if ($maintenances->isEmpty())
        <p class="text-xs text-gray-500 py-8 text-center">Belum ada riwayat maintenance satuan tercatat.</p>
    @else
        <div class="space-y-3">
            @foreach ($maintenances as $mnt)
                <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200/70 dark:border-gray-700 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0 flex-wrap">
                            <span class="font-mono font-bold text-purple-600 dark:text-purple-400">{{ $mnt->maintenance_code }}</span>
                            <span class="px-2 py-0.5 rounded bg-gray-200 dark:bg-gray-700 text-[10px] font-bold uppercase">{{ $mnt->type }}</span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="font-bold text-gray-800 dark:text-gray-200">{{ $mnt->status_label }}</span>
                            @if ($mnt->inventoryItem || $mnt->ticket)
                                <x-action-menu label="Aksi maintenance {{ $mnt->maintenance_code }}" width="w-52">
                                    @if ($mnt->inventoryItem)
                                        <a href="{{ route('inventory.show', $mnt->inventoryItem) }}" role="menuitem"
                                            class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                            <iconify-icon icon="lucide:package" class="text-sm text-telkom-600 shrink-0" aria-hidden="true"></iconify-icon>
                                            <span>Lihat Detail Aset</span>
                                        </a>
                                    @endif
                                    @if ($mnt->ticket)
                                        <a href="{{ route('ticket.show', $mnt->ticket) }}" role="menuitem"
                                            class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                            <iconify-icon icon="lucide:ticket" class="text-sm text-indigo-500 shrink-0" aria-hidden="true"></iconify-icon>
                                            <span>Buka Tiket Terkait</span>
                                        </a>
                                    @endif
                                </x-action-menu>
                            @endif
                        </div>
                    </div>

                    <p class="font-bold text-sm text-gray-900 dark:text-white">{{ $mnt->title }}</p>
                    <p class="text-gray-600 dark:text-gray-300">
                        Aset: <strong>{{ $mnt->inventoryItem?->asset_code }} — {{ $mnt->inventoryItem?->name }}</strong>
                        @if ($mnt->ticket)
                            • Tiket: <a href="{{ route('ticket.show', $mnt->ticket) }}" class="font-mono font-bold text-telkom-600 hover:underline">{{ $mnt->ticket->ticket_number }}</a>
                        @endif
                    </p>

                    @if ($mnt->status === 'in_progress')
                        <form action="{{ route('inventory.maintenances.update', $mnt) }}" method="POST" class="pt-2 border-t border-gray-200 dark:border-gray-700 flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="completed">
                            <select name="result_condition" data-no-select2 class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs">
                                <option value="good">Hasil: Baik / Normal</option>
                                <option value="damaged">Hasil: Masih Rusak</option>
                            </select>
                            <input type="text" name="action_notes" placeholder="Catatan tindakan penyelesaian..." class="flex-1 min-w-[160px] px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs">
                            <input type="hidden" name="auto_resolve_ticket" value="1">
                            <input type="hidden" name="spawn_ticket_on_damage" value="1">
                            <x-button type="submit" variant="table-primary" size="sm">
                                Selesaikan
                            </x-button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($maintenances->hasPages())
            <div data-pagination class="pt-4">
                {{ $maintenances->links() }}
            </div>
        @endif
    @endif
</div>
