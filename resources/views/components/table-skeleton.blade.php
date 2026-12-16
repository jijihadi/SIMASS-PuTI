@props([
    'rows' => 6,
    'showCheckbox' => true,
    'columns' => null,
])

@if (is_array($columns))
    <div class="overflow-x-auto" aria-hidden="true">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800/60 text-gray-400 text-xs font-semibold uppercase">
                <tr>
                    @if ($showCheckbox)
                        <th class="px-4 py-3.5 w-10">
                            <div class="w-4 h-4 rounded bg-gray-200 dark:bg-gray-700 skeleton-shimmer"></div>
                        </th>
                    @endif
                    @foreach ($columns as $col)
                        @php
                            $alignClass = match ($col['align'] ?? 'left') {
                                'center' => 'text-center',
                                'right' => 'text-right',
                                default => 'text-left',
                            };
                        @endphp
                        <th class="px-5 py-3.5 {{ $alignClass }}">{{ $col['label'] ?? '' }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @for ($i = 0; $i < (int) $rows; $i++)
                    <tr>
                        @if ($showCheckbox)
                            <td class="px-4 py-4 align-top">
                                <div class="w-4 h-4 rounded bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                            </td>
                        @endif
                        @foreach ($columns as $col)
                            @php
                                $type = $col['type'] ?? 'text';
                                $align = $col['align'] ?? 'left';
                                $justify = match ($align) {
                                    'center' => 'justify-center',
                                    'right' => 'justify-end',
                                    default => 'justify-start',
                                };
                            @endphp
                            <td class="px-5 py-4 align-top">
                                @switch($type)
                                    @case('code')
                                        <div class="h-6 w-28 rounded-lg bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                                        @break
                                    @case('title')
                                        <div class="space-y-2">
                                            <div class="h-4 w-52 max-w-full rounded bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                                            <div class="h-3.5 w-36 max-w-full rounded bg-gray-100 dark:bg-gray-800/70 skeleton-shimmer"></div>
                                        </div>
                                        @break
                                    @case('avatar')
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-xl bg-gray-200 dark:bg-gray-800 skeleton-shimmer shrink-0"></div>
                                            <div class="space-y-1.5 flex-1">
                                                <div class="h-4 w-36 max-w-full rounded bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                                                <div class="h-3 w-24 rounded bg-gray-100 dark:bg-gray-800/70 skeleton-shimmer"></div>
                                            </div>
                                        </div>
                                        @break
                                    @case('pill')
                                    @case('status')
                                        <div class="flex {{ $justify }}">
                                            <div class="h-6 w-24 rounded-full bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                                        </div>
                                        @break
                                    @case('number')
                                        <div class="flex {{ $justify }}">
                                            <div class="h-4 w-16 rounded bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                                        </div>
                                        @break
                                    @case('actions')
                                        <div class="flex items-center {{ $justify }} gap-1.5">
                                            <div class="h-8 w-16 rounded-xl bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                                            <div class="h-8 w-8 rounded-xl bg-gray-100 dark:bg-gray-800 skeleton-shimmer"></div>
                                        </div>
                                        @break
                                    @default
                                        <div class="space-y-1.5">
                                            <div class="h-3.5 w-36 max-w-full rounded bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                                            <div class="h-3 w-24 rounded bg-gray-100 dark:bg-gray-800/70 skeleton-shimmer"></div>
                                        </div>
                                @endswitch
                            </td>
                        @endforeach
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>
@else
    <div class="overflow-x-auto" aria-hidden="true">
    <table class="w-full text-left text-sm">
        <thead class="bg-gray-50 dark:bg-gray-800/60 text-gray-400 text-xs font-semibold uppercase">
            <tr>
                @if ($showCheckbox)
                    <th class="px-4 py-3.5 w-10">
                        <div class="w-4 h-4 rounded bg-gray-200 dark:bg-gray-700 skeleton-shimmer"></div>
                    </th>
                @endif
                <th class="px-5 py-3.5">Kode</th>
                <th class="px-5 py-3.5">Nama & Info Aset</th>
                <th class="px-4 py-3.5">Kategori</th>
                <th class="px-4 py-3.5">Lokasi / Akses</th>
                <th class="px-4 py-3.5">Status & Kondisi</th>
                <th class="px-4 py-3.5 text-center">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            @for ($i = 0; $i < (int) $rows; $i++)
                <tr>
                    @if ($showCheckbox)
                        <td class="px-4 py-4 align-top">
                            <div class="w-4 h-4 rounded bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                        </td>
                    @endif
                    <td class="px-5 py-4 align-top">
                        <div class="space-y-1.5">
                            <div class="h-6 w-28 rounded-lg bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                            <div class="h-3.5 w-14 rounded bg-gray-100 dark:bg-gray-800/70 skeleton-shimmer"></div>
                        </div>
                    </td>
                    <td class="px-5 py-4 align-top">
                        <div class="space-y-2">
                            <div class="h-4 w-52 max-w-full rounded bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                            <div class="h-3.5 w-36 max-w-full rounded bg-gray-100 dark:bg-gray-800/70 skeleton-shimmer"></div>
                        </div>
                    </td>
                    <td class="px-4 py-4 align-top">
                        <div class="h-6 w-28 rounded-lg bg-gray-100 dark:bg-gray-800 skeleton-shimmer"></div>
                    </td>
                    <td class="px-4 py-4 align-top">
                        <div class="space-y-1.5">
                            <div class="h-3.5 w-44 max-w-full rounded bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                            <div class="h-3.5 w-28 rounded bg-gray-100 dark:bg-gray-800/70 skeleton-shimmer"></div>
                        </div>
                    </td>
                    <td class="px-4 py-4 align-top">
                        <div class="space-y-1.5">
                            <div class="h-5 w-24 rounded-full bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                            <div class="h-3.5 w-20 rounded bg-gray-100 dark:bg-gray-800/70 skeleton-shimmer"></div>
                        </div>
                    </td>
                    <td class="px-4 py-4 align-top">
                        <div class="flex items-center justify-center gap-1.5">
                            <div class="h-8 w-16 rounded-xl bg-gray-200 dark:bg-gray-800 skeleton-shimmer"></div>
                            <div class="h-8 w-8 rounded-xl bg-gray-100 dark:bg-gray-800 skeleton-shimmer"></div>
                        </div>
                    </td>
                </tr>
            @endfor
        </tbody>
    </table>
</div>
@endif
