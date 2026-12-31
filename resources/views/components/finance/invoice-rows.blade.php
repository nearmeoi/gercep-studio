@props(['invoices', 'showClient' => true, 'compact' => false])

<div class="divide-y divide-line-soft">
    @foreach ($invoices as $invoice)
        <a href="{{ route('finance.invoices.show', $invoice) }}" class="group flex items-center gap-4 px-5 py-3.5 transition hover:bg-surface-muted">
            <div class="min-w-0 flex-1">
                <p class="truncate text-[13.5px] font-semibold text-ink group-hover:text-brand-600">{{ $invoice->title }}</p>
                <p class="mt-0.5 truncate text-xs text-muted">
                    {{ $invoice->number }}@if ($showClient) · {{ $invoice->client->company ?: $invoice->client->name }}@endif
                </p>
                <p class="mt-1.5 {{ $compact ? '' : 'sm:hidden' }}"><x-status-badge type="invoice" :status="$invoice->display_status" /></p>
            </div>
            <span class="hidden {{ $compact ? '' : 'sm:block' }}"><x-status-badge type="invoice" :status="$invoice->display_status" /></span>
            <div class="shrink-0 text-right {{ $compact ? '' : 'sm:w-36' }}">
                <p class="text-[13.5px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($invoice->total) }}</p>
                <p class="mt-0.5 text-xs {{ $invoice->display_status === 'terlambat' ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">
                    @if (in_array($invoice->display_status, ['sebagian', 'terlambat'], true) && $invoice->paid_amount > 0)
                        Sisa {{ \App\Support\Rupiah::short($invoice->outstanding()) }}
                    @else
                        Tempo {{ $invoice->due_date->translatedFormat('d M Y') }}
                    @endif
                </p>
            </div>
        </a>
    @endforeach
</div>
