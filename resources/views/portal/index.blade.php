@extends('layouts.app')

@section('title', 'Portal')
@section('section', 'Portal')

@php
    $tints = [
        'info' => 'bg-info-soft text-subtle',
        'teal' => 'bg-teal-soft text-subtle',
        'purple' => 'bg-purple-soft text-subtle',
        'warning' => 'bg-warning-soft text-subtle',
        'danger' => 'bg-danger-soft text-subtle',
        'success' => 'bg-success-soft text-subtle',
    ];
@endphp

@section('content')
<div
    class="space-y-6"
    x-data="{
        q: @js($query),
        index: @js($modules->pluck('search')->values()),
        matches(i) {
            const q = this.q.trim().toLowerCase();
            return q === '' || (this.index[i] || '').includes(q);
        },
        noResults() {
            const q = this.q.trim().toLowerCase();
            return q !== '' && !this.index.some((text) => text.includes(q));
        },
    }"
>
    <section class="app-hero relative overflow-hidden rounded-2xl px-6 py-6 text-white shadow-pop sm:px-8 sm:py-8" data-tour="portal-hero">
        <div class="hero-glow-a pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full blur-3xl" aria-hidden="true"></div>
        <div class="hero-glow-b pointer-events-none absolute -bottom-24 right-10 h-48 w-48 rounded-full blur-3xl" aria-hidden="true"></div>

        <div class="relative max-w-2xl">
            <p class="hero-eyebrow text-[11px] font-bold uppercase tracking-[0.14em]">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h1 class="mt-2 text-[26px] font-semibold tracking-[-0.03em] sm:text-[32px]">Selamat datang, {{ auth()->user()->name }}</h1>
            <p class="hero-sub mt-2 max-w-xl text-[13px] leading-6">
                Pilih modul untuk mulai bekerja. Semua modul berbagi satu akun, satu database, dan alur kerja yang sama.
            </p>
        </div>
    </section>

    <section class="card p-4 sm:p-5" data-tour="portal-search">
        <form method="GET" action="{{ route('portal') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <label for="portal-search" class="flex min-w-0 flex-1 items-center gap-3 rounded-xl border border-line bg-surface-muted px-3.5 py-2.5 transition focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-100">
                <x-icon name="search" class="h-4 w-4 shrink-0 text-faint" />
                <span class="sr-only">Cari modul</span>
                <input
                    id="portal-search"
                    type="search"
                    name="q"
                    value="{{ $query }}"
                    x-model="q"
                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[13px] text-ink outline-none placeholder:text-faint focus:ring-0"
                    placeholder="Cari modul, misalnya arsip atau proyek..."
                    autocomplete="off"
                >
                <kbd class="hidden shrink-0 rounded border border-line bg-surface px-1.5 py-0.5 text-[9px] font-bold text-faint sm:block">Cari</kbd>
            </label>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary btn-sm">Cari</button>
                @if ($query !== '')
                    <a href="{{ route('portal') }}" class="btn-secondary btn-sm">Reset</a>
                @endif
            </div>
        </form>
        <p class="mt-2 text-[11px] text-faint">Pencarian menyaring kartu secara langsung. Tekan Enter untuk menyimpan kata kunci di URL.</p>
    </section>

    @if ($favorites !== [])
        <section class="card p-4 sm:p-5" data-tour="portal-favorites" aria-label="Halaman favorit">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-[13px] font-semibold text-ink">Favorit</h2>
                <span class="text-[11px] font-medium text-faint">{{ count($favorites) }} halaman</span>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($favorites as $favorite)
                    <a href="{{ $favorite['path'] }}" class="group flex items-center gap-2 rounded-lg border border-line bg-surface-muted px-3 py-2 text-[12px] font-medium text-subtle transition hover:border-brand-200 hover:bg-surface-hover hover:text-ink">
                        <x-icon name="star" class="h-3.5 w-3.5 fill-current text-amber-500" />
                        <span class="max-w-[220px] truncate">{{ $favorite['label'] }}</span>
                        <x-icon name="arrow-up-right" class="h-3 w-3 text-faint transition group-hover:text-subtle" />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section data-tour="portal-grid" aria-labelledby="portal-grid-title">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 id="portal-grid-title" class="text-[15px] font-semibold tracking-[-0.01em] text-ink">Modul kerja</h2>
                <p class="mt-0.5 text-[12px] text-muted">Kartu yang tampil mengikuti role dan akses akun Anda.</p>
            </div>
            <p class="text-[11px] font-medium text-faint" x-show="q.trim() === ''">{{ $modules->count() }} modul tersedia</p>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($modules as $module)
                <a
                    href="{{ $module['url'] }}"
                    class="card-interactive group relative flex min-h-[190px] flex-col overflow-hidden p-5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                    data-portal-card
                    data-search-text="{{ $module['search'] }}"
                    x-show="matches({{ $loop->index }})"
                >
                    <span class="pointer-events-none absolute inset-x-0 top-0 h-0.5 bg-brand-500/0 transition group-hover:bg-brand-500/70" aria-hidden="true"></span>

                    <div class="flex items-start justify-between gap-3">
                        @if (! empty($module['image']))
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white shadow-card ring-1 ring-line-soft">
                                <img
                                    src="{{ asset($module['image']) }}"
                                    alt=""
                                    width="112"
                                    height="112"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                >
                            </span>
                        @else
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl {{ $tints[$module['tint']] ?? $tints['info'] }}">
                                <x-icon :name="$module['icon']" class="h-6 w-6" />
                            </span>
                        @endif
                        @if ($module['badge'])
                            <span class="badge badge-gray">{{ $module['badge'] }}</span>
                        @endif
                    </div>

                    <div class="mt-4 flex-1">
                        <h3 class="flex items-center gap-1.5 text-[15px] font-semibold tracking-[-0.01em] text-ink">
                            {{ $module['label'] }}
                            <x-icon name="arrow-up-right" class="h-3.5 w-3.5 text-faint opacity-0 transition group-hover:opacity-100" />
                        </h3>
                        <p class="mt-1.5 text-[12px] leading-5 text-muted">{{ $module['description'] }}</p>
                    </div>

                    <span class="mt-4 inline-flex items-center gap-1.5 text-[11.5px] font-semibold text-brand-600">
                        Buka modul
                        <x-icon name="arrow-right" class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" />
                    </span>
                </a>
            @endforeach
        </div>

        <div class="card mt-4 flex flex-col items-center justify-center gap-2 px-5 py-10 text-center" x-show="noResults()" x-cloak>
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-surface-hover text-faint">
                <x-icon name="search" class="h-5 w-5" />
            </span>
            <p class="text-[13px] font-semibold text-ink">Modul tidak ditemukan</p>
            <p class="text-[12px] text-muted">Coba kata kunci lain atau reset pencarian.</p>
            <button type="button" class="btn-secondary btn-sm mt-1" @click="q = ''; $el.closest('[x-data]').querySelector('#portal-search').value = ''">Reset pencarian</button>
        </div>

        @if ($modules->isEmpty())
            <div class="card mt-4 flex flex-col items-center justify-center gap-2 px-5 py-10 text-center">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-surface-hover text-faint">
                    <x-icon name="search" class="h-5 w-5" />
                </span>
                <p class="text-[13px] font-semibold text-ink">Tidak ada modul yang cocok</p>
                <p class="text-[12px] text-muted">Coba kata kunci lain atau buka kembali seluruh modul.</p>
                <a href="{{ route('portal') }}" class="btn-secondary btn-sm mt-1">Lihat semua modul</a>
            </div>
        @endif
    </section>
</div>
@endsection
