@props([
    'schedules' => null,
])

@php
    $overdueList = $schedules ?? ($overdueMaintenanceSchedules ?? collect());
    $overdueCount = $overdueList->count();
@endphp

@if ($overdueCount > 0)
    <div data-maintenance-overdue-banner
        class="mb-6 rounded-2xl border border-rose-200 dark:border-rose-900/70 bg-rose-50/90 dark:bg-rose-950/40 p-4 sm:p-5 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:alert-octagon" class="text-xl" aria-hidden="true"></iconify-icon>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm font-bold text-rose-900 dark:text-rose-100">
                            Maintenance Rutin Terlambat ({{ $overdueCount }} Jadwal)
                        </h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-600 text-white">
                            Perlu Tindakan PIC / Unit Head
                        </span>
                    </div>
                    <p class="text-xs text-rose-800/90 dark:text-rose-200/85 mt-0.5">
                        Jadwal perawatan berkala di bawah ini sudah melewati waktu pelaksanaan dan belum diselesaikan.
                    </p>
                </div>
            </div>

            <x-button :href="route('inventory.maintenances.index', ['tab' => 'schedules'])" variant="secondary" size="sm" icon="lucide:calendar-clock"
                class="bg-white dark:bg-gray-900 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 hover:bg-rose-100/70 dark:hover:bg-rose-950/60 shrink-0 w-fit">
                Lihat Semua Jadwal
            </x-button>
        </div>

        <div class="mt-3.5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
            @foreach ($overdueList->take(3) as $sched)
                @php
                    $daysLate = $sched->overdueDays();
                    $activeBatch = $sched->activeBatch();
                @endphp
                <div class="rounded-xl bg-white/95 dark:bg-gray-900/90 border border-rose-200/80 dark:border-rose-900/60 p-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono text-[10px] font-bold text-rose-600 dark:text-rose-400">{{ $sched->schedule_code }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                                Terlambat {{ $daysLate }} hari
                            </span>
                        </div>
                        <p class="text-xs font-bold text-gray-900 dark:text-white truncate mt-0.5">{{ $sched->title }}</p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">
                            PIC: {{ $sched->pic?->name ?? '-' }}
                            @if ($sched->next_run_at)
                                · Jadwal: {{ $sched->next_run_at->translatedFormat('j F Y, H:i') }}
                            @endif
                        </p>
                    </div>

                    @can('manage-maintenance')
                        @if ($activeBatch)
                            <x-button :href="route('inventory.bulk.show', $activeBatch)" variant="warning" size="sm" class="shrink-0">
                                Lanjutkan
                            </x-button>
                        @else
                            <form action="{{ route('inventory.schedules.start', $sched) }}" method="POST" class="shrink-0">
                                @csrf
                                <x-button type="submit" variant="danger" size="sm">
                                    Jalankan Sekarang
                                </x-button>
                            </form>
                        @endif
                    @endcan
                </div>
            @endforeach
        </div>
    </div>
@endif
