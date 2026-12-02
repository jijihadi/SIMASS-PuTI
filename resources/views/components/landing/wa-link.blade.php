@props([
    'href' => null,
    'alpineHref' => null,
    'enabledTitle' => 'Chat Admin PuTI lewat WhatsApp',
    'disabledTitle' => 'Nomor WhatsApp belum dikonfigurasi',
])

@php
    $isEnabled = is_string($href) && $href !== '';
@endphp

<a {{ $attributes->class(['opacity-55 cursor-not-allowed' => ! $isEnabled]) }}
    href="{{ $isEnabled ? $href : '#wa-unconfigured' }}"
    @if ($isEnabled)
        target="_blank"
        rel="noopener noreferrer"
        title="{{ $enabledTitle }}"
    @else
        aria-disabled="true"
        tabindex="-1"
        title="{{ $disabledTitle }}"
    @endif
    @if ($alpineHref)
        :href="({{ $alpineHref }}) || '#wa-unconfigured'"
        :target="({{ $alpineHref }}) ? '_blank' : null"
        :rel="({{ $alpineHref }}) ? 'noopener noreferrer' : null"
        :aria-disabled="({{ $alpineHref }}) ? null : 'true'"
        :tabindex="({{ $alpineHref }}) ? null : '-1'"
        :title="({{ $alpineHref }}) ? @js($enabledTitle) : @js($disabledTitle)"
        :class="{ 'opacity-55 cursor-not-allowed': !({{ $alpineHref }}) }"
        @click="if (!({{ $alpineHref }})) $event.preventDefault()"
    @endif>
    {{ $slot }}
</a>
