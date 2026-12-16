<div data-inventory-table-card
    data-asset-ids="{{ Js::from($items->pluck('id')->all()) }}"
    class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
    @if ($items->isEmpty())
        <div class="p-12 text-center">
            <div
                class="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center mx-auto mb-3 text-gray-400">
                <iconify-icon icon="lucide:inbox" class="text-2xl" aria-hidden="true"></iconify-icon>
            </div>
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Belum ada aset inventaris yang sesuai dengan filter.</p>
            <p class="text-xs text-gray-500 mt-1">Tambahkan aset baru atau ubah kata kunci pencarian.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800/60 text-gray-600 dark:text-gray-400 text-xs font-semibold uppercase">
                    <tr>
                        @can('manage-inventory')
                            <th class="px-4 py-3.5 w-10">
                                <input type="checkbox" aria-label="Pilih semua aset"
                                    :checked="allAssetIds.length > 0 && selectedAssetIds.length === allAssetIds.length"
                                    @change="selectedAssetIds = $event.target.checked ? [...allAssetIds] : []"
                                    class="rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                            </th>
                        @endcan
                        <th class="px-5 py-3.5 whitespace-nowrap">Kode</th>
                        <th class="px-5 py-3.5">Nama & Info Aset</th>
                        <th class="px-4 py-3.5">Kategori</th>
                        <th class="px-4 py-3.5">Lokasi / Akses</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Status & Kondisi</th>
                        <th class="px-4 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-700 dark:text-gray-300">
                    @foreach ($items as $item)
                        @php
                            $typeIcon = str_contains((string) $item->asset_type_icon, ':')
                                ? $item->asset_type_icon
                                : 'lucide:' . $item->asset_type_icon;

                            $actionAlert = null;
                            if ($item->asset_type === 'digital' && $item->renewal_date) {
                                if ($item->isRenewalOverdue()) {
                                    $actionAlert = [
                                        'cls' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800',
                                        'icon' => 'lucide:alert-circle',
                                        'text' => 'Lewat Tempo (' . $item->renewal_date->translatedFormat('j F Y') . ')',
                                    ];
                                } elseif ($item->isRenewalComingSoon()) {
                                    $actionAlert = [
                                        'cls' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
                                        'icon' => 'lucide:clock',
                                        'text' => 'Segera Diperbarui (H-' . $item->renewalDaysRemaining() . ' · ' . $item->renewal_date->translatedFormat('j F Y') . ')',
                                    ];
                                }
                            } elseif ($item->asset_type === 'physical' && $item->next_maintenance_date) {
                                if ($item->isMaintenanceOverdue()) {
                                    $actionAlert = [
                                        'cls' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800',
                                        'icon' => 'lucide:alert-octagon',
                                        'text' => 'Maintenance Terlewat (' . $item->next_maintenance_date->translatedFormat('j F Y') . ')',
                                    ];
                                } elseif ($item->isMaintenanceComingSoon()) {
                                    $actionAlert = [
                                        'cls' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
                                        'icon' => 'lucide:wrench',
                                        'text' => 'Perlu Maintenance (H-' . $item->maintenanceDaysRemaining() . ' · ' . $item->next_maintenance_date->translatedFormat('j F Y') . ')',
                                    ];
                                }
                            }

                            $cycleText = null;
                            if ($item->asset_type === 'digital' && $item->billing_cycle) {
                                $cycleText = 'Siklus: ' . $item->billing_cycle_label;
                            } elseif ($item->asset_type === 'physical' && $item->maintenance_cycle) {
                                $cycleText = 'Siklus Rawat: ' . $item->maintenance_cycle_label;
                            }

                            $metaSegments = array_values(array_filter([
                                $item->brand_model,
                                $item->serial_number ? 'SN: ' . $item->serial_number : null,
                                $cycleText,
                            ]));

                            $conditionTone = match ($item->condition) {
                                'damaged' => 'text-rose-600 dark:text-rose-400 font-semibold',
                                'maintenance' => 'text-amber-600 dark:text-amber-400 font-semibold',
                                default => 'text-gray-500 dark:text-gray-400',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition-colors">
                            @can('manage-inventory')
                                <td class="px-4 py-3.5 align-top">
                                    <input type="checkbox" value="{{ $item->id }}" x-model.number="selectedAssetIds"
                                        aria-label="Pilih aset {{ $item->asset_code }}"
                                        class="rounded border-gray-300 text-purple-600 focus:ring-purple-500 mt-1">
                                </td>
                            @endcan

                            {{-- 1. Kode & Tipe (2-row stacked identity, keeps Name cell uncluttered) --}}
                            <td class="px-5 py-3.5 whitespace-nowrap align-top">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-purple-50 dark:bg-purple-950/50 border border-purple-200/80 dark:border-purple-800/60 font-mono font-bold text-xs text-purple-700 dark:text-purple-300">
                                    {{ $item->asset_code }}
                                </span>
                                <span class="mt-1.5 flex items-center gap-1 text-[11px] font-medium text-gray-500 dark:text-gray-400">
                                    <iconify-icon icon="{{ $typeIcon }}" class="text-xs shrink-0" aria-hidden="true"></iconify-icon>
                                    <span>{{ $item->asset_type_label }}</span>
                                </span>
                            </td>

                            {{-- 2. Nama & Info Aset (clean 2-line hierarchy + single actionable alert chip only when due) --}}
                            <td class="px-5 py-3.5 align-top max-w-sm">
                                <a href="{{ route('inventory.show', $item) }}"
                                    class="font-bold text-sm text-gray-900 dark:text-white hover:text-purple-600 dark:hover:text-purple-400 transition leading-snug block">
                                    {{ $item->name }}
                                </a>

                                @if ($metaSegments !== [])
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 truncate" title="{{ implode(' · ', $metaSegments) }}">
                                        {{ implode(' · ', $metaSegments) }}
                                    </p>
                                @endif

                                @if ($actionAlert)
                                    <span class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $actionAlert['cls'] }}">
                                        <iconify-icon icon="{{ $actionAlert['icon'] }}" class="text-xs shrink-0" aria-hidden="true"></iconify-icon>
                                        <span>{{ $actionAlert['text'] }}</span>
                                    </span>
                                @endif
                            </td>

                            {{-- 3. Kategori --}}
                            <td class="px-4 py-3.5 text-xs align-top whitespace-nowrap">
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-medium">
                                    {{ $item->category }}
                                </span>
                            </td>

                            {{-- 4. Lokasi / Detail Akses (deduplicated, 2-line cap with full tooltip) --}}
                            <td class="px-4 py-3.5 text-xs align-top max-w-xs">
                                @if ($item->asset_type === 'digital')
                                    @if ($item->access_url)
                                        <a href="{{ $item->access_url }}" target="_blank" rel="noopener noreferrer"
                                            class="text-blue-600 hover:text-blue-700 dark:text-blue-400 hover:underline inline-flex items-center gap-1 font-semibold break-all">
                                            <iconify-icon icon="lucide:external-link" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
                                            <span class="truncate">{{ $item->access_url }}</span>
                                        </a>
                                    @else
                                        <span class="text-gray-400">Akses internal / cloud</span>
                                    @endif
                                    @if ($item->access_recipients)
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 line-clamp-1" title="{{ $item->access_recipients }}">
                                            {{ $item->access_recipients }}
                                        </p>
                                    @endif
                                @else
                                    <p class="font-medium text-gray-800 dark:text-gray-200 leading-relaxed line-clamp-2" title="{{ $item->display_location }}">
                                        {{ $item->display_location }}
                                    </p>
                                @endif
                            </td>

                            {{-- 5. Status & Kondisi (single pill + calm secondary condition line) --}}
                            <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $item->status_badge_class }}">
                                    {{ $item->status_label }}
                                </span>
                                <p class="mt-1 text-[11px] {{ $conditionTone }}">
                                    Kondisi: {{ $item->condition_label }}
                                </p>
                            </td>

                            {{-- 6. Aksi (preserves SN text-selection + Origin-Aware Menu) --}}
                            <td class="px-4 py-3.5 text-center align-top whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <x-button variant="table" size="table" icon="eye" href="{{ route('inventory.show', $item) }}">
                                        Detail
                                    </x-button>

                                    <x-action-menu label="Menu aksi {{ $item->asset_code }}">
                                        <a href="{{ route('inventory.show', $item) }}" role="menuitem"
                                            class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 font-medium transition">
                                            <iconify-icon icon="lucide:eye" class="text-sm text-gray-400 shrink-0" aria-hidden="true"></iconify-icon>
                                            <span>Lihat Detail &amp; Riwayat</span>
                                        </a>
                                        @can('manage-inventory')
                                            <a href="{{ route('inventory.show', ['item' => $item, 'edit' => 1]) }}" role="menuitem"
                                                class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 font-medium transition">
                                                <iconify-icon icon="lucide:pencil" class="text-sm text-blue-500 shrink-0" aria-hidden="true"></iconify-icon>
                                                <span>Ubah Aset</span>
                                            </a>
                                        @endcan
                                        <a href="{{ route('inventory.show', $item) }}#maintenance-history" role="menuitem"
                                            class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 font-medium transition">
                                            <iconify-icon icon="lucide:wrench" class="text-sm text-amber-500 shrink-0" aria-hidden="true"></iconify-icon>
                                            <span>Riwayat Maintenance</span>
                                        </a>
                                    </x-action-menu>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-100 dark:border-gray-800" data-inventory-pagination>
            {{ $items->links() }}
        </div>
    @endif
</div>
