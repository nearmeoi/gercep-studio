@props(['href', 'label'])

{{-- Hanya untuk halaman detail. Halaman yang sudah ada di sidebar tidak perlu tombol kembali. --}}
@php
    $menuRoutes = collect(config('modules.modules'))->pluck('sidebar')->flatten(1)
        ->flatMap(fn (array $item): array => $item['tabs'] ?? [$item])->pluck('route');
@endphp
@unless ($menuRoutes->contains(request()->route()?->getName()))
    <a href="{{ $href }}" class="back-link no-print"><x-icon name="chevron-left" class="h-4 w-4 shrink-0" /><span class="truncate">{{ $label }}</span></a>
@endunless
