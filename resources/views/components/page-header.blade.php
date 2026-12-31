@props(['title', 'description' => null, 'crumbs' => []])

{{-- Kepala halaman baku. Dari $crumbs hanya induk terdekat yang tampil, dan hanya di halaman detail. --}}
<div>
    @if ($crumbs)
        <x-back :href="end($crumbs)" :label="array_key_last($crumbs)" />
    @endif
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="page-title">{{ $title }}</h1>
                {{ $badge ?? '' }}
            </div>
            @if ($description)
                <p class="mt-1 max-w-2xl text-[13.5px] leading-5 text-muted">{{ $description }}</p>
            @endif
        </div>
        @if (trim($slot))
            <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">{{ $slot }}</div>
        @endif
    </div>
</div>
