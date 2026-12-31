@props(['payments', 'deletable' => true])

<div class="divide-y divide-line-soft">
    @foreach ($payments as $payment)
        <div class="flex items-center gap-3 px-5 py-3">
            <div class="min-w-0 flex-1">
                <p class="text-[13.5px] font-semibold text-ink">{{ $payment->entry_date->translatedFormat('d M Y') }}</p>
                <p class="mt-0.5 truncate text-xs text-muted">{{ $payment->account?->name ?? 'Tanpa rekening' }}{{ $payment->notes ? ' · '.$payment->notes : '' }}</p>
            </div>
            @if ($payment->isIncome())
                <a href="{{ route('finance.transactions.receipt', $payment) }}" class="btn-secondary btn-sm"><x-icon name="printer" class="h-3.5 w-3.5" />Kwitansi</a>
            @endif
            @if ($payment->proof_path)
                <a href="{{ route('finance.transactions.proof', $payment) }}" class="icon-btn" title="Unduh bukti" aria-label="Unduh bukti"><x-icon name="download" class="h-4 w-4" /></a>
            @endif
            <p class="shrink-0 text-[13.5px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($payment->nominal) }}</p>
            @if ($deletable)
                <x-confirm-form :action="route('finance.transactions.destroy', [$payment, 'kembali' => 1])" title="Hapus pembayaran ini?" description="Transaksinya ikut terhapus dan sisa yang harus dibayar naik lagi." label="Hapus" icon-only class="icon-btn text-[var(--danger-text)]" />
            @endif
        </div>
    @endforeach
</div>
