@props(['document'])

{{-- Rincian baca-saja; di ponsel jumlah dan harga pindah ke bawah uraian. --}}
<div class="divide-y divide-line-soft">
    @foreach ($document->lines() as $line)
        <div class="flex items-start justify-between gap-4 px-5 py-3">
            <div class="min-w-0">
                <p class="text-[13.5px] font-medium text-ink">{{ $line['description'] }}</p>
                <p class="mt-0.5 text-xs tabular-nums text-muted">{{ rtrim(rtrim(number_format($line['quantity'], 2, ',', '.'), '0'), ',') }} × {{ \App\Support\Rupiah::format($line['price']) }}</p>
            </div>
            <p class="shrink-0 text-[13.5px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($line['subtotal']) }}</p>
        </div>
    @endforeach
</div>
<div class="flex items-center justify-between gap-4 border-t border-line px-5 py-4">
    <span class="text-[13.5px] font-semibold text-muted">Total</span>
    <span class="text-[18px] font-bold tabular-nums text-ink">{{ \App\Support\Rupiah::format($document->total) }}</span>
</div>
