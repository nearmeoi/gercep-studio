@props(['label', 'value', 'hint' => null, 'icon' => null, 'tone' => null, 'href' => null])

@php
    $tones = [
        'green' => ['bg-success-soft text-[var(--success-text)]', 'text-[var(--success-text)]'],
        'red' => ['bg-danger-soft text-[var(--danger-text)]', 'text-[var(--danger-text)]'],
        'amber' => ['bg-warning-soft text-[var(--warning-text)]', 'text-[var(--warning-text)]'],
    ];
    [$iconClass, $valueClass] = $tones[$tone] ?? ['bg-surface-hover text-faint', 'text-ink'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => ($href ? 'card-interactive' : 'card').' block min-w-0 p-4']) }}>
    <div class="flex items-start justify-between gap-2">
        <p class="text-xs font-semibold text-muted">{{ $label }}</p>
        @if ($icon)
            <span class="hidden h-7 w-7 shrink-0 items-center justify-center rounded-lg sm:flex {{ $iconClass }}">
                <x-icon :name="$icon" class="h-3.5 w-3.5" />
            </span>
        @endif
    </div>
    <p class="mt-2 break-words text-[17px] font-semibold leading-tight tabular-nums sm:text-[19px] {{ $valueClass }}">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1.5 text-xs leading-4 text-muted">{{ $hint }}</p>
    @endif
</{{ $tag }}>
