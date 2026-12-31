@props(['name', 'title', 'noun', 'submit', 'description' => null, 'danger' => false])

<template x-if="ask === '{{ $name }}'">
    <div class="fixed inset-0 z-[80] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="bulk-{{ $name }}">
        <div class="absolute inset-0 bg-navy-950/40 backdrop-blur-[2px]" @click="ask = null"></div>
        <div class="relative max-h-[85vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-surface p-6 shadow-pop">
            <h3 id="bulk-{{ $name }}" class="text-[17px] font-bold text-ink">{{ $title }} <span x-text="ids.length"></span> {{ $noun }}</h3>
            @if ($description)<p class="mt-1.5 text-[14px] leading-6 text-muted">{{ $description }}</p>@endif
            @if (trim($slot))<div class="mt-4 space-y-4">{{ $slot }}</div>@endif
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" class="btn-secondary" @click="ask = null" x-init="$nextTick(() => $el.focus())">Batal</button>
                <button type="submit" class="{{ $danger ? 'btn-danger' : 'btn-primary' }}">{{ $submit }}</button>
            </div>
        </div>
    </div>
</template>
