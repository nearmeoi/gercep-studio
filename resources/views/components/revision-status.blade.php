@props(['status' => 'diajukan'])

@php
    $map = [
        'diajukan' => [
            'label' => 'Diajukan',
            'icon' => 'send',
            'class' => 'border-[#CCE0FF] bg-[#E9F2FF] text-[#0C66E4]',
        ],
        'diproses' => [
            'label' => 'Diproses',
            'icon' => 'timer',
            'class' => 'border-[#F5E6A8] bg-[#FFF7D6] text-[#7F5F01]',
        ],
        'selesai' => [
            'label' => 'Selesai',
            'icon' => 'check-circle',
            'class' => 'border-[#BAF3DB] bg-[#DCFFF1] text-[#216E4E]',
        ],
        'ditolak' => [
            'label' => 'Ditolak',
            'icon' => 'x',
            'class' => 'border-[#FFD5D2] bg-[#FFEDEB] text-[#AE2E24]',
        ],
    ];

    $meta = $map[$status] ?? $map['diajukan'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-2.5 py-1 text-[11.5px] font-bold leading-5 {$meta['class']}"]) }}>
    <x-icon :name="$meta['icon']" class="h-3.5 w-3.5" />
    {{ $meta['label'] }}
</span>
