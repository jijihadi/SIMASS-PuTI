@props([
    'label' => 'Tahan untuk Hapus',
    'holdingLabel' => 'Menahan...',
    'doneLabel' => 'Menghapus...',
    'duration' => 1200,
    'size' => 'md',
    'variant' => 'table-danger',
    'icon' => 'trash-2',
])

@php
    $sizeClasses = [
        'sm' => 'px-3.5 py-2 text-xs rounded-xl gap-1.5',
        'md' => 'px-4 py-2.5 text-sm rounded-xl gap-2',
        'lg' => 'px-6 py-3 text-sm rounded-2xl gap-2',
    ][$size] ?? 'px-4 py-2.5 text-sm rounded-xl gap-2';

    $isSolid = $variant === 'danger';
    $variantClasses = $isSolid
        ? 'bg-rose-600 text-white hover:bg-rose-700 border border-rose-600 shadow-sm focus-visible:ring-rose-500/40'
        : 'bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/50 dark:text-rose-300 dark:hover:bg-rose-950/80 border border-rose-200 dark:border-rose-900 focus-visible:ring-rose-500/40';

    $fillClass = $isSolid
        ? 'bg-rose-900/45 dark:bg-black/35'
        : 'bg-rose-600/20 dark:bg-rose-500/30';

    $iconName = str_contains($icon, ':') ? $icon : 'lucide:' . $icon;
@endphp

<button
    type="button"
    x-data="{
        holding: false,
        committed: false,
        progress: 0,
        rafId: null,
        startedAt: 0,
        durationMs: {{ (int) $duration }},
        get progressText() {
            return Math.round(this.progress * 100) + '%';
        },
        startHold(e) {
            if (this.committed || this.holding) return;
            if (e.type === 'pointerdown' && e.button !== 0 && e.pointerType === 'mouse') return;
            this.holding = true;
            this.startedAt = performance.now();
            const step = (now) => {
                if (!this.holding || this.committed) return;
                const elapsed = now - this.startedAt;
                this.progress = Math.min(1, elapsed / this.durationMs);
                if (this.progress >= 1) {
                    this.commit();
                    return;
                }
                this.rafId = requestAnimationFrame(step);
            };
            this.rafId = requestAnimationFrame(step);
        },
        cancelHold() {
            if (this.committed) return;
            this.holding = false;
            this.progress = 0;
            if (this.rafId !== null) {
                cancelAnimationFrame(this.rafId);
                this.rafId = null;
            }
        },
        commit() {
            if (this.committed) return;
            this.committed = true;
            this.holding = false;
            this.progress = 1;
            if (this.rafId !== null) {
                cancelAnimationFrame(this.rafId);
                this.rafId = null;
            }
            const formId = this.$el.getAttribute('form');
            const form = formId ? document.getElementById(formId) : this.$el.closest('form');
            if (form) {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            } else {
                this.$dispatch('hold-confirmed');
            }
        }
    }"
    @pointerdown.prevent="startHold($event)"
    @pointerup="cancelHold()"
    @pointerleave="cancelHold()"
    @pointercancel="cancelHold()"
    @blur="cancelHold()"
    @keydown.enter.prevent="if (!$event.repeat) startHold($event)"
    @keydown.space.prevent="if (!$event.repeat) startHold($event)"
    @keyup.enter="cancelHold()"
    @keyup.space="cancelHold()"
    :disabled="committed"
    :aria-busy="holding.toString()"
    aria-label="{{ $label }}"
    {{ $attributes->merge([
        'class' => 'relative overflow-hidden select-none inline-flex items-center justify-center font-semibold transition duration-150 active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 ' . $sizeClasses . ' ' . $variantClasses,
    ]) }}>
    <span aria-hidden="true"
        class="pointer-events-none absolute inset-0 origin-left {{ $fillClass }}"
        :class="holding ? 'transition-none' : 'transition-transform duration-150 ease-out'"
        :style="'transform: scaleX(' + progress + ')'"></span>

    <span class="relative z-10 inline-flex items-center gap-1.5">
        <iconify-icon icon="{{ $iconName }}" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
        <span x-text="committed ? @js($doneLabel) : (holding ? (@js($holdingLabel) + ' ' + progressText) : @js($label))">{{ $label }}</span>
    </span>
</button>
