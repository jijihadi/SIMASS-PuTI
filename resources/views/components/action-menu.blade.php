@props([
    'label' => 'Aksi lainnya',
    'width' => 'w-52',
])

<div class="inline-flex"
    x-data="{
        open: false,
        top: 0,
        left: 0,
        origin: 'top right',
        toggle() {
            if (this.open) {
                this.close();
                return;
            }
            window.dispatchEvent(new CustomEvent('action-menu:close-all'));
            this.open = true;
            this.$nextTick(() => this.positionMenu());
        },
        close() {
            this.open = false;
        },
        positionMenu() {
            const trigger = this.$refs.trigger;
            const menu = this.$refs.menu;
            if (!trigger || !menu) return;

            const rect = trigger.getBoundingClientRect();
            const menuW = menu.offsetWidth || 208;
            const menuH = menu.offsetHeight || 150;
            const margin = 12;
            const gap = 6;

            const spaceBelow = window.innerHeight - rect.bottom;
            const spaceAbove = rect.top;
            const flipUp = spaceBelow < (menuH + margin) && spaceAbove > (menuH + margin);

            const vOrigin = flipUp ? 'bottom' : 'top';
            const computedTop = flipUp
                ? Math.max(margin, rect.top - menuH - gap)
                : Math.min(window.innerHeight - menuH - margin, rect.bottom + gap);

            let computedLeft = rect.right - menuW;
            let hOrigin = 'right';
            if (computedLeft < margin) {
                computedLeft = Math.min(window.innerWidth - menuW - margin, Math.max(margin, rect.left));
                hOrigin = 'left';
            }

            this.top = computedTop;
            this.left = computedLeft;
            this.origin = vOrigin + ' ' + hOrigin;
        }
    }"
    @action-menu:close-all.window="close()"
    @keydown.escape.window="if (open) close()"
    @scroll.window="if (open) close()"
    @resize.window="if (open) close()">

    <button type="button"
        x-ref="trigger"
        @click.stop="toggle()"
        :aria-expanded="open.toString()"
        aria-haspopup="menu"
        aria-label="{{ $label }}"
        title="{{ $label }}"
        class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white active:scale-[0.98] transition duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-telkom-500/40">
        <iconify-icon icon="lucide:more-vertical" class="text-base" aria-hidden="true"></iconify-icon>
    </button>

    <template x-teleport="body">
        <div x-show="open"
            x-cloak
            x-ref="menu"
            role="menu"
            @click.outside="close()"
            @click="if ($event.target.closest('a, button')) close()"
            x-transition:enter="transition duration-150 ease-out"
            x-transition:enter-start="opacity-0 scale-[0.97]"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition duration-150 ease-out"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-[0.97]"
            :style="{ position: 'fixed', top: top + 'px', left: left + 'px', transformOrigin: origin }"
            class="z-50 {{ $width }} max-w-[calc(100vw-2rem)] rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-xl py-1.5 text-xs">
            {{ $slot }}
        </div>
    </template>
</div>
