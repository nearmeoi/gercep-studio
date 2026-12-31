@props(['label', 'value', 'hint' => null, 'icon' => null, 'tone' => null, 'href' => null])

@php
    $tones = [
        'green' => 'text-[var(--success-text)]',
        'red' => 'text-[var(--danger-text)]',
        'amber' => 'text-[var(--warning-text)]',
    ];
    $valueClass = $tones[$tone] ?? 'text-ink';
    $hue = ['green' => 'hue-3', 'red' => 'hue-alert', 'amber' => 'hue-4'][$tone] ?? '';
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => ($href ? 'card-interactive' : 'card').' stat '.$hue.' block min-w-0 p-4']) }}>
    <p class="text-[13px] text-muted">{{ $label }}</p>
    <p class="mt-1.5 break-words text-[17px] font-semibold leading-tight tabular-nums sm:text-[19px] {{ $valueClass }}">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1.5 text-xs leading-4 text-muted">{{ $hint }}</p>
    @endif
</{{ $tag }}>
