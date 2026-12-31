<div {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
    <div class="min-w-0 flex-1">{{ $slot }}</div>
    <button type="button" class="btn-ghost shrink-0" x-show="all.length > 0" @click="on ? stop() : on = true" :aria-pressed="on" x-text="on ? 'Selesai' : 'Pilih'">Pilih</button>
</div>
