@extends('layouts.app')

@section('title', 'Portal')

@section('content')
<div class="portal-page">
    <header>
        <p class="text-[15px] font-medium text-white/75">{{ today()->translatedFormat('l, d F Y') }}</p>
        <h1 class="mt-1 text-[32px] font-bold leading-[1.1] tracking-[-0.035em] text-white sm:text-[46px]">Halo, {{ explode(' ', auth()->user()->name)[0] }}. Mau ke mana?</h1>
    </header>

    <nav class="portal-grid" data-count="{{ $modules->count() }}" aria-label="Modul">
        @foreach ($modules as $module)
            <a href="{{ $module['url'] }}" class="portal-tile" data-tile="{{ $module['key'] }}">
                <x-portal-art :name="$module['key']" />
                <span class="relative mt-auto block">
                    <span class="block text-[19px] font-bold leading-tight tracking-[-0.02em] sm:text-[23px]">{{ $module['label'] }}</span>
                    <span class="mt-1 block text-[13px] leading-5 text-white/90 sm:text-[14px]">{{ $module['status'] }}</span>
                </span>
            </a>
        @endforeach
    </nav>
</div>
@endsection
