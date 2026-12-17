<div data-noc-search-banner>
    @if (($search ?? '') !== '')
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 rounded-2xl border text-xs {{ ($totalSearchMatches ?? 0) > 0 ? 'bg-blue-50/70 dark:bg-blue-950/30 border-blue-200 dark:border-blue-900 text-blue-800 dark:text-blue-200' : 'bg-amber-50/80 dark:bg-amber-950/30 border-amber-200 dark:border-amber-900 text-amber-800 dark:text-amber-200' }}">
            <div class="flex items-center gap-2">
                <iconify-icon icon="lucide:search" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
                @if (($totalSearchMatches ?? 0) > 0)
                    <span>
                        Ditemukan <strong>{{ $totalSearchMatches }}</strong> tiket cocok untuk "<strong>{{ $search }}</strong>" di seluruh kategori antrean.
                    </span>
                @else
                    <span>
                        Tidak ada tiket cocok untuk "<strong>{{ $search }}</strong>" di seluruh kategori antrean.
                    </span>
                @endif
            </div>
            <button type="button" @click.prevent="resetTaskSearch()"
                class="font-semibold underline hover:opacity-80 transition">
                Reset Pencarian
            </button>
        </div>
    @endif
</div>
