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
    $classes = 'bg-surface-hover text-subtle';
@endphp

<span
    {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center justify-center rounded-full font-bold ring-2 ring-white $classes $size $text"]) }}
    title="{{ $displayName }}"
    aria-label="{{ $displayName }}"
>{{ $initials }}</span>
