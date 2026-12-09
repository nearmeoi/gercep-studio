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
    @portal-search.window="q = $event.detail"
>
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

    <section data-tour="portal-grid" aria-label="Modul">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($modules as $module)
                <a
                    href="{{ $module['url'] }}"
                    class="card-interactive group relative flex min-h-[208px] flex-col items-center justify-center gap-4 overflow-hidden p-6 text-center focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                    data-portal-card
                    data-search-text="{{ $module['search'] }}"
                    x-show="matches({{ $loop->index }})"
                >
                    <span class="pointer-events-none absolute inset-x-0 top-0 h-0.5 bg-brand-500/0 transition group-hover:bg-brand-500/70" aria-hidden="true"></span>

                    @if (! empty($module['image']))
                        <span class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-3xl bg-white shadow-card ring-1 ring-line-soft">
                            <img
                                src="{{ asset($module['image']) }}"
                                alt=""
                                width="160"
                                height="160"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                            >
                        </span>
                    @else
                        <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-3xl {{ $tints[$module['tint']] ?? $tints['info'] }}">
                            <x-icon :name="$module['icon']" class="h-9 w-9" />
                        </span>
                    @endif

                    <div class="flex flex-col items-center gap-2">
                        <h3 class="text-[17px] font-semibold tracking-[-0.01em] text-ink">{{ $module['label'] }}</h3>
                        @if ($module['badge'])
                            <span class="badge badge-gray">{{ $module['badge'] }}</span>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>

        <div class="card mt-4 flex flex-col items-center justify-center gap-2 px-5 py-10 text-center" x-show="noResults()" x-cloak>
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-surface-hover text-faint">
                <x-icon name="search" class="h-5 w-5" />
            </span>
            <p class="text-[13px] font-semibold text-ink">Modul tidak ditemukan</p>
            <p class="text-[12px] text-muted">Coba kata kunci lain atau reset pencarian.</p>
            <a href="{{ route('portal') }}" class="btn-secondary btn-sm mt-1">Reset pencarian</a>
        </div>
    </section>
</div>
@endsection
