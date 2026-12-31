@props(['ids'])

{{-- Mode "Pilih": centang dan bilah aksi hanya muncul setelah tombolnya ditekan. --}}
<div class="space-y-5" x-data="{
    on: false,
    ids: [],
    ask: null,
    all: @js($ids->values()),
    has(id) { return this.ids.includes(id); },
    toggle(id) { this.ids = this.has(id) ? this.ids.filter((item) => item !== id) : [...this.ids, id]; },
    pick(event, id) { if (this.on) { event.preventDefault(); this.toggle(id); } },
    toggleAll() { this.ids = this.ids.length === this.all.length ? [] : [...this.all]; },
    stop() { this.on = false; this.ids = []; this.ask = null; },
}" @keydown.escape.window="ask ? ask = null : stop()">
    {{ $slot }}
</div>
