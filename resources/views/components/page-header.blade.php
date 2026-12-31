@props(['title', 'description' => null, 'crumbs' => []])

{{-- Kepala halaman baku. $crumbs: ['Label' => 'url'], halaman aktif tidak perlu ditulis. --}}
<div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-faint">
            <a href="{{ route('dashboard') }}" class="hover:text-subtle">Beranda</a>
            @foreach ($crumbs as $label => $url)
                <span>/</span>
                <a href="{{ $url }}" class="hover:text-subtle">{{ $label }}</a>
            @endforeach
            <span>/</span>
            <span class="max-w-[240px] truncate">{{ $title }}</span>
        </div>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <h1 class="text-[26px] font-semibold leading-tight tracking-[-0.03em] text-ink">{{ $title }}</h1>
            {{ $badge ?? '' }}
        </div>
        @if ($description)
            <p class="mt-1 max-w-2xl text-[13px] leading-5 text-muted">{{ $description }}</p>
        @endif
    </div>
    @if (trim($slot))
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
