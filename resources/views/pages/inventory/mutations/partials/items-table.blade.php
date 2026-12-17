<div data-mutations-table-card
    class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
    <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="font-bold text-sm text-gray-900 dark:text-white">Pilih Aset untuk Dimutasi</h3>
            <p class="text-xs text-gray-500">Centang satu atau banyak barang yang akan dipindahkan posisinya</p>
        </div>
        <div class="text-xs text-gray-500">
            Terpilih: <strong class="text-blue-600 font-bold" x-text="selectedItems.length">0</strong> aset
            <span class="mx-1 text-gray-300 dark:text-gray-700">|</span>
            Total: <strong class="text-gray-900 dark:text-white">{{ $items->total() }}</strong>
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="p-12 text-center text-xs text-gray-500">
            <iconify-icon icon="lucide:package-search" class="text-[32px] mx-auto mb-2 text-gray-400" aria-hidden="true"></iconify-icon>
            <p class="font-semibold text-gray-700 dark:text-gray-300">Tidak ada aset fisik ditemukan pada filter ini.</p>
        </div>
    @else
        <div class="overflow-x-auto max-h-[500px]">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 dark:bg-gray-800/60 sticky top-0 font-semibold text-gray-600 dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-3 w-10 text-center">
                            <input type="checkbox" @click="toggleAll()" :checked="selectAll" aria-label="Pilih semua aset pada halaman ini"
                                class="rounded border-gray-300 text-telkom-600">
                        </th>
                        <th class="px-4 py-3">Kode Aset</th>
                        <th class="px-4 py-3">Nama &amp; Model</th>
                        <th class="px-4 py-3">Lokasi Saat Ini</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Kondisi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-700 dark:text-gray-300">
                    @foreach ($items as $item)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-850/50 transition">
                            <td class="px-4 py-3.5 text-center">
                                <input type="checkbox" value="{{ $item->id }}" x-model="selectedItems" aria-label="Pilih aset {{ $item->asset_code }}"
                                    class="item-checkbox rounded border-gray-300 text-telkom-600">
                            </td>
                            <td class="px-4 py-3.5 font-mono font-bold text-purple-600 dark:text-purple-400 whitespace-nowrap">{{ $item->asset_code }}</td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-gray-900 dark:text-white">{{ $item->name }}</p>
                                @if ($item->brand_model)
                                    <p class="text-[11px] text-gray-400">{{ $item->brand_model }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-medium">{{ $item->display_location }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 dark:bg-gray-800">
                                    {{ $item->status_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 dark:bg-gray-800">
                                    {{ $item->condition_label }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div data-pagination class="p-3 border-t border-gray-100 dark:border-gray-800 text-xs">
                {{ $items->links() }}
            </div>
        @endif
    @endif
</div>
