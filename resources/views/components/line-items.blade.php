@props(['items', 'placeholder' => 'Contoh: Desain halaman utama'])

@php
    $rows = collect(old('items', $items))->map(fn ($item) => [
        'description' => (string) ($item['description'] ?? ''),
        'quantity' => (string) ($item['quantity'] ?? 1),
        'price' => (string) ($item['price'] ?? 0),
    ])->values()->all();
@endphp

{{-- Rincian barang/jasa. Total di sini hanya pratinjau; server menghitung ulang saat disimpan. --}}
<div
    x-data="{
        rows: @js($rows),
        rupiah(value) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(value || 0)); },
        subtotal(row) { return Math.round((parseFloat(row.quantity) || 0) * (parseInt(row.price) || 0)); },
        get total() { return this.rows.reduce((sum, row) => sum + this.subtotal(row), 0); }
    }"
    @fill-price.window="if (rows.length === 1 && !rows[0].description) rows[0] = { description: $event.detail.description, quantity: '1', price: String($event.detail.price) }"
>
    <div class="hidden grid-cols-[minmax(0,1fr)_80px_150px_130px_32px] gap-2 px-0.5 text-xs font-semibold text-muted sm:grid">
        <span>Uraian</span><span>Jumlah</span><span>Harga satuan (Rp)</span><span class="text-right">Subtotal</span><span></span>
    </div>
    <div class="mt-1.5 space-y-3 sm:space-y-2">
        <template x-for="(row, index) in rows" :key="index">
            <div class="grid grid-cols-[72px_minmax(0,1fr)_32px] items-center gap-2 rounded-xl border border-line-soft p-2.5 sm:grid-cols-[minmax(0,1fr)_80px_150px_130px_32px] sm:border-0 sm:p-0">
                <input type="text" class="input col-span-3 sm:col-span-1" :name="`items[${index}][description]`" x-model="row.description" maxlength="255" required placeholder="{{ $placeholder }}" :aria-label="`Uraian baris ${index + 1}`">
                <input type="number" class="input tabular-nums" :name="`items[${index}][quantity]`" x-model="row.quantity" min="0.01" step="0.01" required :aria-label="`Jumlah baris ${index + 1}`">
                <input type="number" class="input tabular-nums" :name="`items[${index}][price]`" x-model="row.price" min="0" step="1" required :aria-label="`Harga satuan baris ${index + 1}`">
                <span class="order-last col-span-3 text-right text-[13.5px] font-semibold tabular-nums text-ink sm:order-none sm:col-span-1" x-text="rupiah(subtotal(row))"></span>
                <button type="button" class="icon-btn h-8 w-8" @click="rows.splice(index, 1)" :disabled="rows.length === 1" :class="rows.length === 1 && 'invisible'" aria-label="Hapus baris">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                </button>
            </div>
        </template>
    </div>
    @foreach (collect($errors->get('items.*'))->flatten()->merge($errors->get('items'))->unique() as $message)
        <p class="error-text"><x-icon name="alert-circle" class="mt-px h-3.5 w-3.5 shrink-0" /><span>{{ $message }}</span></p>
    @endforeach
    <div class="mt-3 flex items-center justify-between gap-3">
        <button type="button" class="btn-secondary btn-sm" @click="rows.push({ description: '', quantity: '1', price: '0' })">
            <x-icon name="plus" class="h-3.5 w-3.5" />
            Tambah baris
        </button>
        <p class="text-right">
            <span class="text-xs font-semibold text-muted">Total</span>
            <span class="ml-2 text-[18px] font-bold tabular-nums text-ink" x-text="rupiah(total)"></span>
        </p>
    </div>
</div>
