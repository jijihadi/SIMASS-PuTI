@props([
    'mode' => 'input',
    'name' => null,
    'id' => null,
    'value' => '1',
    'checked' => false,
    'disabled' => false,
    'label' => null,
    'onLabel' => 'Aktif',
    'offLabel' => 'Nonaktif',
    'showLabel' => true,
    'includeHidden' => true,
    'color' => 'telkom',
    'size' => 'sm',
])

@php
    $sizeMap = [
        'sm' => [
            'track' => 'h-5 w-9',
            'thumb' => 'h-3.5 w-3.5 top-0.5 left-0.5',
            'travel' => '1rem',
        ],
        'md' => [
            'track' => 'h-6 w-11',
            'thumb' => 'h-4 w-4 top-[3px] left-[3px]',
            'travel' => '1.25rem',
        ],
    ];

    $colorMap = [
        'telkom' => [
            'input' => 'peer-checked:bg-telkom-600 peer-checked:border-telkom-600 peer-checked:hover:bg-telkom-700 peer-checked:hover:border-telkom-700 dark:peer-checked:bg-telkom-500 dark:peer-checked:border-telkom-500 dark:peer-checked:hover:bg-telkom-400 peer-focus-visible:ring-telkom-500/40 peer-checked:shadow-xs peer-checked:shadow-telkom-600/20',
            'submitTrack' => 'bg-telkom-600 border-telkom-600 group-hover:bg-telkom-700 group-hover:border-telkom-700 dark:bg-telkom-500 dark:border-telkom-500 dark:group-hover:bg-telkom-400 shadow-xs shadow-telkom-600/20',
            'submitRing' => 'focus-visible:ring-telkom-500/40',
        ],
        'emerald' => [
            'input' => 'peer-checked:bg-emerald-600 peer-checked:border-emerald-600 peer-checked:hover:bg-emerald-700 peer-checked:hover:border-emerald-700 dark:peer-checked:bg-emerald-500 dark:peer-checked:border-emerald-500 peer-focus-visible:ring-emerald-500/40 peer-checked:shadow-xs',
            'submitTrack' => 'bg-emerald-600 border-emerald-600 group-hover:bg-emerald-700 group-hover:border-emerald-700 dark:bg-emerald-500 dark:border-emerald-500 shadow-xs',
            'submitRing' => 'focus-visible:ring-emerald-500/40',
        ],
        'amber' => [
            'input' => 'peer-checked:bg-amber-600 peer-checked:border-amber-600 peer-checked:hover:bg-amber-700 peer-checked:hover:border-amber-700 dark:peer-checked:bg-amber-500 dark:peer-checked:border-amber-500 peer-focus-visible:ring-amber-500/40 peer-checked:shadow-xs',
            'submitTrack' => 'bg-amber-600 border-amber-600 group-hover:bg-amber-700 group-hover:border-amber-700 dark:bg-amber-500 dark:border-amber-500 shadow-xs',
            'submitRing' => 'focus-visible:ring-amber-500/40',
        ],
    ];

    $s = $sizeMap[$size] ?? $sizeMap['sm'];
    $c = $colorMap[$color] ?? $colorMap['telkom'];
@endphp

@if ($mode === 'submit')
    @php
        $resolvedText = $slot->isNotEmpty() ? $slot : ($label ?? ($checked ? $onLabel : $offLabel));
        $trackClasses = $checked
            ? 'is-checked ' . $c['submitTrack']
            : 'bg-gray-200 border-gray-300/90 group-hover:bg-gray-300/80 dark:bg-gray-800 dark:border-gray-700 dark:group-hover:bg-gray-700';
        $textColor = $checked ? 'text-gray-900 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400';
    @endphp
    <button type="submit"
        role="switch"
        aria-checked="{{ $checked ? 'true' : 'false' }}"
        @if ($name) name="{{ $name }}" value="{{ $value }}" @endif
        @disabled($disabled)
        {{ $attributes->merge(['class' => 'group inline-flex items-center gap-2.5 cursor-pointer select-none active:scale-[0.98] transition duration-150 disabled:opacity-50 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 rounded-full ' . $c['submitRing']]) }}>
        <span style="--toggle-travel: {{ $s['travel'] }};"
            class="toggle-track relative inline-flex shrink-0 rounded-full border transition-colors duration-150 ease-out {{ $s['track'] }} {{ $trackClasses }}">
            <span class="toggle-thumb absolute inline-block rounded-full bg-white dark:bg-gray-100 shadow-sm ring-1 ring-black/5 {{ $s['thumb'] }}"></span>
        </span>
        @if ($showLabel)
            <span class="text-xs font-semibold transition-colors duration-150 {{ $textColor }}">{{ $resolvedText }}</span>
        @endif
    </button>
@else
    @php
        $inputId = $id ?: 'toggle-' . \Illuminate\Support\Str::random(8);
    @endphp
    <div class="inline-flex items-center gap-2.5 select-none">
        @if ($includeHidden && $name)
            <input type="hidden" name="{{ $name }}" value="0">
        @endif
        <input type="checkbox"
            role="switch"
            id="{{ $inputId }}"
            @if ($name) name="{{ $name }}" @endif
            value="{{ $value }}"
            @checked($checked)
            @disabled($disabled)
            {{ $attributes->merge(['class' => 'sr-only peer']) }}>
        <label for="{{ $inputId }}"
            aria-hidden="true"
            style="--toggle-travel: {{ $s['travel'] }};"
            class="toggle-track relative inline-flex shrink-0 cursor-pointer rounded-full border bg-gray-200 border-gray-300/90 hover:bg-gray-300/80 dark:bg-gray-800 dark:border-gray-700 dark:hover:bg-gray-700 transition-colors duration-150 ease-out peer-disabled:opacity-50 peer-disabled:cursor-not-allowed peer-focus-visible:ring-2 peer-focus-visible:ring-offset-2 dark:peer-focus-visible:ring-offset-gray-900 {{ $s['track'] }} {{ $c['input'] }}">
            <span class="toggle-thumb absolute inline-block rounded-full bg-white dark:bg-gray-100 shadow-sm ring-1 ring-black/5 {{ $s['thumb'] }}"></span>
        </label>
        @if ($showLabel && ($slot->isNotEmpty() || $label))
            <label for="{{ $inputId }}"
                class="text-xs font-semibold text-gray-500 dark:text-gray-400 peer-checked:text-gray-900 dark:peer-checked:text-gray-100 cursor-pointer transition-colors duration-150 peer-disabled:opacity-50 peer-disabled:cursor-not-allowed">
                {{ $slot->isNotEmpty() ? $slot : $label }}
            </label>
        @endif
    </div>
@endif
