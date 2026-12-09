@props(['type', 'label' => null])

@php
    $styles = [
        'masuk' => 'bg-[var(--success-soft)] text-[var(--success-text)]',
        'keluar' => 'bg-[var(--danger-soft)] text-[var(--danger-text)]',
        'alokasi' => 'bg-[var(--warning-soft)] text-[var(--warning-text)]',
    ];
    $icons = [
        'masuk' => 'trending-up',
        'keluar' => 'wallet',
        'alokasi' => 'shield',
    ];
    $text = $label ?? (\App\Models\FinanceEntry::TYPE_SHORT[$type] ?? ucfirst((string) $type));
@endphp

<span {{ $attributes->merge(['class' => 'badge '.($styles[$type] ?? '')]) }}>
    <x-icon :name="$icons[$type] ?? 'circle'" class="h-3 w-3" />
    {{ $text }}
</span>
