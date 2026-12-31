@props([
    'user' => null,
    'name' => null,
    'size' => 'h-8 w-8',
    'text' => 'text-xs',
])

@php
    $displayName = $user?->name ?? $name ?? '?';
    $words = preg_split('/\s+/', trim($displayName)) ?: [];
    $initials = strtoupper(collect($words)->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('')) ?: '?';
    // Warna tetap per orang, supaya mudah dikenali di daftar.
    $classes = 'avatar hue-'.(crc32($displayName) % 6);
@endphp

<span
    {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center justify-center rounded-full font-bold ring-2 ring-surface $classes $size $text"]) }}
    title="{{ $displayName }}"
    aria-label="{{ $displayName }}"
>{{ $initials }}</span>
