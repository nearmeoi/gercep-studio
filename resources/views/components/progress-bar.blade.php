@props([
    'value' => 0,
    'tone' => 'brand',
    'height' => 'h-1.5',
    'showLabel' => false,
])

@php
    $width = max(0, min(100, (int) $value));
    $tones = [
        'brand' => 'bg-brand-500',
        'green' => 'bg-success',
        'yellow' => 'bg-warning',
        'red' => 'bg-danger',
        'purple' => 'bg-purple',
    ];
    $toneClass = $tones[$tone] ?? $tones['brand'];
@endphp

<div {{ $attributes->merge(['class' => 'flex min-w-0 items-center gap-2.5']) }}>
    <div class="progress-track {{ $height }}">
        <div class="progress-fill {{ $toneClass }}" style="width: {{ $width }}%"></div>
    </div>
    @if ($showLabel)
        <span class="w-9 shrink-0 text-right text-[11px] font-semibold tabular-nums text-subtle">{{ $width }}%</span>
    @endif
</div>
