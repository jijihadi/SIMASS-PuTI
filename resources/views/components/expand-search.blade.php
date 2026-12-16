@props([
    'name' => 'search',
    'value' => '',
    'triggerLabel' => 'Cari Aset',
    'placeholder' => 'Cari kode, nama, SN, lisensi...',
    'shortcut' => '/',
    'align' => 'left',
])

<div x-data="{
        expanded: false,
        query: @js((string) $value),
        debounceTimer: null,
        openSearch() {
            this.expanded = true;
            this.$nextTick(() => {
                const input = this.$refs.desktopInput;
                if (input) {
                    input.focus();
                    input.select();
                }
            });
        },
        emitChange(immediate = false) {
            clearTimeout(this.debounceTimer);
            const trigger = () => {
                this.$el.dispatchEvent(new CustomEvent('expand-search:change', { bubbles: true, detail: { value: this.query } }));
            };
            if (immediate) {
                trigger();
            } else {
                this.debounceTimer = setTimeout(trigger, 300);
            }
        },
        clearQuery(collapseDesktop = false) {
            this.query = '';
            this.emitChange(true);
            if (collapseDesktop) {
                this.expanded = false;
            }
        },
        handleShortcut(e) {
            if (e.key !== @js($shortcut) || e.ctrlKey || e.metaKey || e.altKey) return;
            const active = document.activeElement;
            if (active && (active.matches('input, textarea, select') || active.isContentEditable)) return;
            e.preventDefault();
            if (window.innerWidth >= 640) {
                this.openSearch();
            } else {
                this.$refs.mobileInput?.focus();
            }
        }
    }"
    @keydown.window="handleShortcut($event)"
    @expand-search:reset.window="query = ''; expanded = false;"
    class="relative">

    {{-- Mobile (< 640px): Always full-width for ergonomic tap targets --}}
    <div class="sm:hidden relative flex items-center">
        <iconify-icon icon="lucide:search" class="text-sm text-gray-400 absolute left-3 pointer-events-none" aria-hidden="true"></iconify-icon>
        <input x-ref="mobileInput"
            type="text"
            value="{{ $value }}"
            x-model="query"
            @input="emitChange(false)"
            @keydown.enter.prevent="emitChange(true)"
            placeholder="{{ $placeholder }}"
            aria-label="{{ $placeholder }}"
            class="w-full h-10 pl-9 pr-8 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-telkom-500/30 focus:border-telkom-500">
        <button type="button"
            x-show="query.length > 0"
            x-cloak
            @click="clearQuery(false)"
            aria-label="Hapus pencarian"
            class="absolute right-2 p-1 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
            <iconify-icon icon="lucide:x" class="text-sm" aria-hidden="true"></iconify-icon>
        </button>
    </div>

    {{-- Desktop (>= 640px): Compact resting trigger + GPU overlay expand (zero sibling reflow) --}}
    <div class="hidden sm:block relative h-10">
        <input type="hidden" name="{{ $name }}" :value="query">

        <div class="h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 inline-flex items-center transition duration-150"
            :class="query.trim() !== '' ? 'border-telkom-300 dark:border-telkom-700 bg-telkom-50/40 dark:bg-telkom-950/20' : 'hover:bg-gray-100 dark:hover:bg-gray-700/80'">
            <button type="button"
                @click.stop="openSearch()"
                :aria-expanded="expanded.toString()"
                class="h-full px-3 text-xs font-semibold text-gray-600 dark:text-gray-300 inline-flex items-center gap-2 active:scale-[0.98] whitespace-nowrap focus:outline-none">
                <iconify-icon icon="lucide:search" class="text-sm text-gray-400 shrink-0" aria-hidden="true"></iconify-icon>
                <span x-text="query.trim() !== '' ? query.trim() : @js($triggerLabel)" class="max-w-[9rem] truncate">{{ $triggerLabel }}</span>
                <kbd x-show="query.trim() === ''"
                    class="px-1.5 py-0.5 rounded bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-[10px] font-mono text-gray-400">{{ $shortcut }}</kbd>
            </button>
            <button type="button"
                x-show="query.trim() !== ''"
                x-cloak
                @click.stop="clearQuery(true)"
                aria-label="Hapus pencarian"
                class="pr-2.5 pl-1 h-full text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 inline-flex items-center transition">
                <iconify-icon icon="lucide:x" class="text-sm" aria-hidden="true"></iconify-icon>
            </button>
        </div>

        <div x-show="expanded"
            x-cloak
            @click.outside="expanded = false"
            x-transition:enter="transition duration-150 ease-out"
            x-transition:enter-start="opacity-0 scale-x-95"
            x-transition:enter-end="opacity-100 scale-x-100"
            x-transition:leave="transition duration-150 ease-out"
            x-transition:leave-start="opacity-100 scale-x-100"
            x-transition:leave-end="opacity-0 scale-x-95"
            style="transform-origin: {{ $align === 'right' ? 'right center' : 'left center' }};"
            class="absolute {{ $align === 'right' ? 'right-0' : 'left-0' }} top-0 z-20 w-72 lg:w-80 max-w-[calc(100vw-2rem)] h-10 flex items-center bg-white dark:bg-gray-900 rounded-xl border border-telkom-400 dark:border-telkom-500 shadow-lg ring-2 ring-telkom-500/20">
            <iconify-icon icon="lucide:search" class="text-sm text-telkom-600 dark:text-telkom-400 absolute left-3 pointer-events-none" aria-hidden="true"></iconify-icon>
            <input x-ref="desktopInput"
                type="text"
                x-model="query"
                @input="emitChange(false)"
                @keydown.enter.prevent="emitChange(true)"
                @keydown.escape.prevent="expanded = false; $event.target.blur();"
                placeholder="{{ $placeholder }}"
                aria-label="{{ $placeholder }}"
                class="w-full h-full pl-9 pr-9 bg-transparent text-xs text-gray-900 dark:text-gray-100 focus:outline-none rounded-xl">
            <button type="button"
                x-show="query.length > 0"
                x-cloak
                @mousedown.prevent
                @click.stop="clearQuery(true)"
                aria-label="Hapus pencarian"
                class="absolute right-2 p-1 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                <iconify-icon icon="lucide:x" class="text-sm" aria-hidden="true"></iconify-icon>
            </button>
        </div>
    </div>
</div>
