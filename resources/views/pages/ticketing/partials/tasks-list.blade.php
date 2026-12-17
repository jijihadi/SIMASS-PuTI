@php
    $assignableTicketIds = $tickets->getCollection()
        ->filter(static fn ($t) => ! $t->isFinalStatus())
        ->pluck('id')
        ->values()
        ->all();
@endphp

<div data-noc-list-wrap
    data-active-tab="{{ $tab }}"
    data-assignable-ids="{{ Js::from($assignableTicketIds) }}"
    class="space-y-4">

    @can('assign-ticket')
        @if (! empty($assignableTicketIds) && ($eligibleTechnicians ?? collect())->isNotEmpty())
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 text-xs shadow-xs">
                <div class="inline-flex items-center gap-2 font-semibold text-gray-700 dark:text-gray-300">
                    <input id="tasks_select_all" type="checkbox"
                        :checked="assignableIds.length > 0 && selectedTicketIds.length === assignableIds.length"
                        @change="selectedTicketIds = $event.target.checked ? [...assignableIds] : []"
                        class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                    <label for="tasks_select_all" class="cursor-pointer">Pilih Semua Tiket Aktif (<span x-text="selectedTicketIds.length"></span>/<span x-text="assignableIds.length"></span>)</label>
                </div>

                <form x-show="selectedTicketIds.length > 0" x-cloak
                    method="POST" action="{{ route('ticket.bulk-assign') }}"
                    class="flex flex-wrap items-center gap-2">
                    @csrf
                    <template x-for="id in selectedTicketIds" :key="'tassign-' + id">
                        <input type="hidden" name="ticket_ids[]" :value="id">
                    </template>
                    <select name="assigned_to" x-model="bulkAssigneeId" required
                        class="px-3 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs text-gray-900 dark:text-white">
                        <option value="">-- Pilih Teknisi PIC --</option>
                        @foreach ($eligibleTechnicians as $tech)
                            <option value="{{ $tech->id }}">{{ $tech->name }}</option>
                        @endforeach
                    </select>
                    <x-button type="submit" variant="primary" size="sm">
                        Tugaskan Terpilih
                    </x-button>
                    <x-button type="button" variant="secondary" size="sm" @click="selectedTicketIds = []">
                        Batal
                    </x-button>
                </form>
            </div>
        @endif
    @endcan

    @if ($tickets->isEmpty())
        <div data-noc-list
            class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-12 text-center shadow-sm">
            <div
                class="w-14 h-14 rounded-3xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-gray-400 mx-auto mb-3">
                <iconify-icon icon="lucide:check-circle" class="text-[28px] text-emerald-500" aria-hidden="true"></iconify-icon>
            </div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Tidak ada antrean pada kategori ini</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                @if (($search ?? '') !== '')
                    Tidak ada tiket pada kategori ini yang cocok dengan pencarian "{{ $search }}".
                @else
                    Semua tiket pada filter terpilih telah selesai atau belum ada tiket baru.
                @endif
            </p>
        </div>
    @else
        <div data-noc-list class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($tickets as $ticket)
                <div
                    class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm hover:border-telkom-500 dark:hover:border-telkom-500 transition flex flex-col justify-between space-y-4">

                    <div>
                        <!-- Header Card -->
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="flex items-center gap-2">
                                @can('assign-ticket')
                                    @if (! $ticket->isFinalStatus())
                                        <input type="checkbox" value="{{ $ticket->id }}" x-model.number="selectedTicketIds"
                                            aria-label="Pilih tiket {{ $ticket->ticket_number }}"
                                            class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                                    @endif
                                @endcan
                                <span class="font-mono text-xs font-bold text-telkom-600 dark:text-telkom-400">
                                    {{ $ticket->ticket_number }}
                                </span>
                            </div>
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
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $badgeStyle }}">
                                {{ $ticket->user_status_label }}
                            </span>
                        </div>

                        <!-- Title & Service -->
                        <h3 class="font-bold text-sm text-gray-900 dark:text-white line-clamp-2 leading-snug">
                            {{ $ticket->title }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-1.5">
                            <iconify-icon icon="lucide:tag" class="text-sm text-gray-400" aria-hidden="true"></iconify-icon>
                            <span>{{ $ticket->service_item }}</span>
                        </p>

                        @if ($ticket->location)
                            <p
                                class="text-xs text-gray-600 dark:text-gray-300 mt-1 flex items-center gap-1.5 font-medium">
                                <iconify-icon icon="lucide:map-pin" class="text-sm text-telkom-500" aria-hidden="true"></iconify-icon>
                                <span>{{ $ticket->location }}</span>
                            </p>
                        @endif
                    </div>

                    <!-- Footer Card Details -->
                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 text-xs space-y-2.5">
                        <div class="flex items-center justify-between text-gray-500">
                            <span>Pelapor: <strong>{{ $ticket->reporter_display_name }}</strong></span>
                            <span class="text-[10px]">{{ $ticket->created_at->diffForHumans() }}</span>
                        </div>

                        <div class="flex items-center justify-between text-gray-500">
                            <span>Teknisi PIC:</span>
                            <span class="font-semibold text-gray-900 dark:text-white flex items-center gap-1.5">
                                <span>{{ $ticket->assignee?->name ?? 'Belum Ditugaskan' }}</span>
                                @if ($ticket->collaborators->isNotEmpty())
                                    <span
                                        class="px-1.5 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-[10px] font-semibold text-gray-600 dark:text-gray-300"
                                        title="{{ $ticket->collaborators->pluck('name')->join(', ') }}">
                                        +{{ $ticket->collaborators->count() }} tim
                                    </span>
                                @endif
                            </span>
                        </div>

                        <div class="pt-1 flex items-center justify-between gap-2">
                            <x-button :href="route('ticket.show', $ticket)" variant="table" size="md" class="w-full">
                                <span>Buka Detail &amp; Aksi</span>
                                <iconify-icon icon="lucide:arrow-right" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
                            </x-button>
                        </div>
                    </div>

                </div>
            @endforeach
        </div>

        @if ($tickets->hasPages())
            <div data-pagination class="p-4 bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-sm">
                {{ $tickets->links() }}
            </div>
        @endif
    @endif
</div>
