@props(['class' => 'h-8 w-8', 'tone' => 'color'])

{{-- Logo asli Gercep. Versi putih dipakai di bidang ungu dan otomatis di mode gelap. --}}
@if ($tone === 'white')
    <img src="{{ asset('images/brand/logo-white.svg') }}" alt="" {{ $attributes->merge(['class' => $class]) }}>
@else
    <img src="{{ asset('images/brand/logo.svg') }}" alt="" {{ $attributes->merge(['class' => $class.' brand-on-light']) }}>
    <img src="{{ asset('images/brand/logo-white.svg') }}" alt="" {{ $attributes->merge(['class' => $class.' brand-on-dark']) }}>
@endif
