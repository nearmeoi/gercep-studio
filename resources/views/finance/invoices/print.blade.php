@extends('layouts.print')

@section('title', 'Tagihan '.$invoice->number)
@section('back', route('finance.invoices.show', $invoice))

@section('doc')
    <h1>Tagihan</h1>
    <p>{{ $invoice->number }}</p>
    @if ($invoice->display_status === 'lunas')
        <span class="stamp ok">LUNAS</span>
    @elseif ($invoice->isDraft())
        <span class="stamp warn">DRAF</span>
    @elseif ($invoice->status === \App\Models\Invoice::STATUS_BATAL)
        <span class="stamp bad">DIBATALKAN</span>
    @endif
@endsection

@section('content')
    <div class="grid">
        <div>
            <div class="label">Ditagihkan kepada</div>
            <div class="value">{{ $invoice->client->company ?: $invoice->client->name }}<small>{{ collect([$invoice->client->company ? $invoice->client->name : null, $invoice->client->email, $invoice->client->whatsapp])->filter()->implode(' · ') }}</small></div>
        </div>
        <div>
            <div class="label">Untuk</div>
            <div class="value">{{ $invoice->title }}</div>
        </div>
        <div>
            <div class="label">Tanggal tagihan</div>
            <div class="value">{{ $invoice->issue_date->translatedFormat('d F Y') }}</div>
        </div>
        <div>
            <div class="label">Jatuh tempo</div>
            <div class="value">{{ $invoice->due_date->translatedFormat('d F Y') }}</div>
        </div>
    </div>

    <x-print-lines :document="$invoice" />

    <div class="sums">
        @if ($invoice->paid_amount > 0)
            <div><span>Total</span><span>{{ \App\Support\Rupiah::format($invoice->total) }}</span></div>
            <div><span>Sudah dibayar</span><span>{{ \App\Support\Rupiah::format($invoice->paid_amount) }}</span></div>
        @endif
        <div class="grand"><span>{{ $invoice->paid_amount > 0 ? 'Sisa tagihan' : 'Total tagihan' }}</span><span>{{ \App\Support\Rupiah::format($invoice->outstanding()) }}</span></div>
    </div>

    @if ($invoice->account && $invoice->outstanding() > 0)
        <div class="grid">
            <div>
                <div class="label">Pembayaran ke</div>
                <div class="value">{{ $invoice->account->bank_name ?: $invoice->account->name }}<small>{{ collect([$invoice->account->account_number, $invoice->account->account_holder ? 'a.n. '.$invoice->account->account_holder : null])->filter()->implode(' · ') }}</small></div>
            </div>
        </div>
    @endif

    @if ($invoice->notes || $company['invoice_footer'])
        <div class="note">{{ collect([$invoice->notes, $company['invoice_footer']])->filter()->implode("\n\n") }}</div>
    @endif
@endsection
