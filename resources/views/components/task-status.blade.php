@props(['status' => 'Belum'])

@php
    $map = [
        'Done' => [
            'icon' => 'check',
            'class' => 'border-[#BAF3DB] bg-[#DCFFF1] text-[#216E4E]',
        ],
        'Berjalan' => [
            'icon' => 'play',
            'class' => 'border-[#CCE0FF] bg-[#E9F2FF] text-[#0C66E4]',
        ],
        'Terhambat' => [
            'icon' => 'alert-triangle',
            'class' => 'border-[#FFD5D2] bg-[#FFEDEB] text-[#AE2E24]',
        ],
        'Belum' => [
            'icon' => 'circle',
            'class' => 'border-[#E2E8F0] bg-[#F1F5F9] text-[#475569]',
        ],
    ];

    $meta = $map[$status] ?? $map['Belum'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex min-w-[112px] items-center justify-center gap-1.5 whitespace-nowrap rounded-full border px-3 py-1 text-[12px] font-bold leading-5 {$meta['class']}"]) }}>
    <x-icon :name="$meta['icon']" class="h-3.5 w-3.5" />
    {{ $status }}
</span>
