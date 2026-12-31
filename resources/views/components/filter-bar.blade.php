@props(['action', 'value' => '', 'placeholder' => 'Cari...', 'fields' => [], 'hidden' => []])

@php
    // Saringan yang sedang dipakai dihitung dari URL supaya tombolnya bisa memberi tahu.
    $active = collect($fields)->filter(fn (string $field): bool => filled(request()->query($field)))->count();
@endphp

{{-- Pencarian selalu terlihat; saringan lain disimpan di balik satu tombol dan langsung berlaku. --}}
<form method="GET" action="{{ $action }}" class="flex items-center gap-2" role="search" data-auto-submit x-data="{ filters: false }" @keydown.escape="filters = false">
    @foreach (array_filter($hidden) as $name => $item)
        <input type="hidden" name="{{ $name }}" value="{{ $item }}">
    @endforeach
    <div class="relative min-w-0 flex-1 sm:max-w-sm">
        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-faint" />
        <input name="q" type="search" value="{{ $value }}" class="input pl-10" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
    </div>
    @if (trim($slot))
        <div class="relative">
            <button type="button" class="btn-secondary" @click="filters = !filters" :aria-expanded="filters" aria-label="Saring{{ $active ? ', '.$active.' aktif' : '' }}">
                <x-icon name="filter" class="h-4 w-4" />
                <span class="hidden sm:inline">Saring</span>
                @if ($active)
                    <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-500 px-1 text-xs font-bold text-white">{{ $active }}</span>
                @endif
            </button>
            <div x-show="filters" x-cloak x-transition @click.outside="filters = false" class="menu right-0 mt-1.5 w-72 space-y-2.5 p-3.5 sm:left-0 sm:right-auto">
                {{ $slot }}
            </div>
        </div>
    @endif
    @if ($active || filled($value))
        <a href="{{ $action }}{{ array_filter($hidden) ? '?'.http_build_query(array_filter($hidden)) : '' }}" class="btn-ghost">Reset</a>
    @endif
</form>
