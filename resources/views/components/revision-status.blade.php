@props(['status' => 'diajukan'])

@php
    $map = [
        'diajukan' => [
            'label' => 'Diajukan',
            'icon' => 'send',
            'class' => 'border-line bg-surface text-subtle',
        ],
        'diproses' => [
            'label' => 'Diproses',
            'icon' => 'timer',
            'class' => 'border-line bg-surface text-subtle',
        ],
        'selesai' => [
            'label' => 'Selesai',
            'icon' => 'check-circle',
            'class' => 'border-line bg-surface text-subtle',
        ],
        'ditolak' => [
            'label' => 'Ditolak',
            'icon' => 'x',
            'class' => 'border-line bg-surface text-[#AE2E24]',
        ],
    ];

    $meta = $map[$status] ?? $map['diajukan'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-2.5 py-1 text-[11.5px] font-semibold leading-5 {$meta['class']}"]) }}>
    <x-icon :name="$meta['icon']" class="h-3.5 w-3.5" />
    {{ $meta['label'] }}
</span>
