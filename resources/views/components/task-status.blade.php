@props(['status' => 'Belum'])

@php
    $map = [
        'Done' => [
            'icon' => 'check',
            'class' => 'border-line bg-surface text-subtle',
        ],
        'Berjalan' => [
            'icon' => 'play',
            'class' => 'border-line bg-surface text-subtle',
        ],
        'Terhambat' => [
            'icon' => 'alert-triangle',
            'class' => 'border-line bg-surface text-[#AE2E24]',
        ],
        'Belum' => [
            'icon' => 'circle',
            'class' => 'border-line bg-surface text-muted',
        ],
    ];

    $meta = $map[$status] ?? $map['Belum'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex min-w-[112px] items-center justify-center gap-1.5 whitespace-nowrap rounded-full border px-3 py-1 text-[12px] font-semibold leading-5 {$meta['class']}"]) }}>
    <x-icon :name="$meta['icon']" class="h-3.5 w-3.5" />
    {{ $status }}
</span>
