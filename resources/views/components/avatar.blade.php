@props([
    'user' => null,
    'name' => null,
    'size' => 'h-8 w-8',
    'text' => 'text-[11px]',
])

@php
    $displayName = $user?->name ?? $name ?? '?';
    $words = preg_split('/\s+/', trim($displayName)) ?: [];
    $initials = strtoupper(collect($words)->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('')) ?: '?';
    $palettes = [
        'bg-[#E9F2FF] text-[#0C66E4]',
        'bg-[#F3F0FF] text-[#5E4DB2]',
        'bg-[#DCFFF1] text-[#216E4E]',
        'bg-[#FFF7D6] text-[#7F5F01]',
        'bg-[#FFEDEB] text-[#AE2E24]',
        'bg-[#E6FCFF] text-[#206A83]',
    ];
    $classes = $user?->avatarClasses() ?? $palettes[abs(crc32($displayName)) % count($palettes)];
@endphp

<span
    {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center justify-center rounded-full font-bold ring-2 ring-white $classes $size $text"]) }}
    title="{{ $displayName }}"
    aria-label="{{ $displayName }}"
>{{ $initials }}</span>
