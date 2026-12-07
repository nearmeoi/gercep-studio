@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="flex h-11 w-11 items-center justify-center rounded-xl border border-line bg-[#FAFBFC] text-muted">
        <x-icon :name="$icon" class="h-5 w-5" />
    </div>
    <p class="mt-3 text-sm font-semibold text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-xs leading-5 text-muted">{{ $description }}</p>
    @endif
    @if (trim($slot))
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
