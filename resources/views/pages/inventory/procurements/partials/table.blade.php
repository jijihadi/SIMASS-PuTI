<div data-procurement-table-card
    class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[820px] text-left text-xs">
            <thead class="bg-gray-50 dark:bg-gray-800/60 text-gray-600 dark:text-gray-400 uppercase font-semibold border-b border-gray-100 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3.5">Kode</th>
                    <th class="px-5 py-3.5">Judul &amp; Sumber</th>
                    <th class="px-5 py-3.5">Jenis</th>
                    <th class="px-5 py-3.5">PIC &amp; Lokasi</th>
                    <th class="px-5 py-3.5 text-center">Barang &amp; Vendor</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($procurements as $proc)
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/30 transition">
                        <td class="px-5 py-3.5 font-mono font-bold text-telkom-600 dark:text-telkom-400 whitespace-nowrap">
                            <a href="{{ route('inventory.procurements.show', $proc) }}" class="hover:underline">
                                {{ $proc->procurement_code }}
                            </a>
                        </td>
                        <td class="px-5 py-3.5 max-w-xs">
                            <p class="font-bold text-gray-900 dark:text-white truncate">{{ $proc->title }}</p>
                            @if ($proc->sourceTicket)
                                <p class="text-[11px] text-gray-500 mt-0.5">Tiket #{{ $proc->sourceTicket->ticket_number }}</p>
                            @elseif ($proc->sourceBulkBatch)
                                <p class="text-[11px] text-gray-500 mt-0.5">Batch {{ $proc->sourceBulkBatch->batch_code }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $proc->type_badge_class }}">
                                {{ $proc->typeEnum()?->shortLabel() ?? $proc->type_label }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-gray-800 dark:text-gray-200">{{ $proc->pic?->name ?? '-' }}</p>
                            <p class="text-[11px] text-gray-500">{{ $proc->campusLocation?->name ?? 'Lintas Lokasi' }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-center whitespace-nowrap">
                            <span class="font-bold text-gray-900 dark:text-white">{{ $proc->items_count }}</span> barang ·
                            <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $proc->rfq_invites_count }}</span> vendor
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $proc->status_badge_class }}">
                                {{ $proc->status_label }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <x-button :href="route('inventory.procurements.show', $proc)" variant="table-blue" size="table" icon="eye">
                                    Detail
                                </x-button>

                                <x-action-menu label="Aksi pengadaan {{ $proc->procurement_code }}" width="w-56">
                                    <a href="{{ route('inventory.procurements.show', $proc) }}" role="menuitem"
                                        class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                        <iconify-icon icon="lucide:eye" class="text-sm text-gray-400 shrink-0" aria-hidden="true"></iconify-icon>
                                        <span>Lihat Ringkasan &amp; Item</span>
                                    </a>
                                    <a href="{{ route('inventory.procurements.show', [$proc, 'tab' => 'documents']) }}" role="menuitem"
                                        class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                        <iconify-icon icon="lucide:calculator" class="text-sm text-indigo-500 shrink-0" aria-hidden="true"></iconify-icon>
                                        <span>Spesifikasi &amp; RAB</span>
                                    </a>
                                    <a href="{{ route('inventory.procurements.show', [$proc, 'tab' => 'rfq']) }}" role="menuitem"
                                        class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                        <iconify-icon icon="lucide:link" class="text-sm text-amber-500 shrink-0" aria-hidden="true"></iconify-icon>
                                        <span>Penawaran Vendor (RFQ)</span>
                                    </a>
                                    <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>
                                    <a href="{{ route('inventory.procurements.rab.xlsx', $proc) }}" role="menuitem"
                                        class="flex items-center gap-2.5 px-3.5 py-2 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition font-semibold">
                                        <iconify-icon icon="lucide:file-spreadsheet" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
                                        <span>Export RAB (.xlsx)</span>
                                    </a>
                                </x-action-menu>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-gray-500 dark:text-gray-400">
                            Belum ada pengadaan. Klik "Buat Pengadaan" atau ajukan penggantian dari Tiket.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($procurements->hasPages())
        <div data-pagination class="p-4 border-t border-gray-100 dark:border-gray-800">
            {{ $procurements->links() }}
        </div>
    @endif
</div>
