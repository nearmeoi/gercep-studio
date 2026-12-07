@props(['class' => 'h-8 w-8'])

@php
    $gradientId = 'gercep-mark-'.substr(md5(uniqid('', true)), 0, 10);
@endphp

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="{{ $gradientId }}" x1="4" y1="2" x2="37" y2="39" gradientUnits="userSpaceOnUse">
            <stop stop-color="#388BFF" />
            <stop offset="1" stop-color="#0C66E4" />
        </linearGradient>
    </defs>
    <rect width="40" height="40" rx="11" fill="url(#{{ $gradientId }})" />
    <path d="M10.5 26.8 21.2 11.4h5.7L16.2 26.8h-5.7Z" fill="white" fill-opacity=".96" />
    <path d="M17.2 29.4 27.9 14h5.7L23 29.4h-5.8Z" fill="white" fill-opacity=".72" />
    <path d="M23.7 32 30.9 21h5.4l-7.2 11h-5.4Z" fill="white" fill-opacity=".48" />
</svg>
