@props(['action', 'noun'])

{{-- Semua aksi lewat dialog, jadi tidak ada perubahan massal karena salah sentuh. --}}
<template x-teleport="body">
    <form method="POST" action="{{ $action }}">
        @csrf
        <input type="hidden" name="action" :value="ask">
        <template x-for="id in ids" :key="id"><input type="hidden" name="ids[]" :value="id"></template>

        <div x-show="on" x-cloak x-transition.opacity.duration.150ms class="bulk-bar" role="region" aria-label="Aksi untuk {{ $noun }} terpilih">
            <button type="button" class="btn-ghost" @click="toggleAll()" x-text="ids.length === all.length ? 'Batal pilih' : 'Pilih semua'"></button>
            <span class="min-w-0 flex-1 text-[13.5px] font-semibold text-ink" aria-live="polite" x-text="ids.length ? ids.length + ' dipilih' : 'Ketuk {{ $noun }}'"></span>
            <div class="flex items-center gap-2" x-show="ids.length > 0">{{ $slot }}</div>
        </div>

        {{ $dialogs }}
    </form>
</template>
