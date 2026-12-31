@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-10 text-center']) }}>
    <div class="empty-art" aria-hidden="true">
        <svg viewBox="0 0 120 84" fill="none">
            <ellipse class="empty-art-ground" cx="60" cy="76" rx="42" ry="5" />
            <rect class="empty-art-back" x="24" y="16" width="50" height="50" rx="10" transform="rotate(-8 49 41)" />
            <rect class="empty-art-front" x="36" y="14" width="52" height="54" rx="11" />
            <circle class="empty-art-dot" cx="98" cy="20" r="4" />
            <circle class="empty-art-dot" cx="16" cy="54" r="3" />
            <path class="empty-art-spark" d="M102 42v8M98 46h8" stroke-width="2.4" stroke-linecap="round" />
        </svg>
        <x-icon :name="$icon" class="empty-art-icon h-6 w-6" />
    </div>
    <p class="mt-3 text-sm font-semibold text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-xs leading-5 text-muted">{{ $description }}</p>
    @endif
    @if (trim($slot))
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
