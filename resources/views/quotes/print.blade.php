@extends('layouts.print')

@section('title', 'Penawaran '.$quote->number)
@section('back', route('quotes.show', $quote))

@section('doc')
    <h1>Penawaran harga</h1>
    <p>{{ $quote->number }}</p>
@endsection

@section('content')
    <div class="grid">
        <div>
            <div class="label">Kepada</div>
            <div class="value">{{ $quote->client->company ?: $quote->client->name }}<small>{{ $quote->client->company ? $quote->client->name : '' }}</small></div>
        </div>
        <div>
            <div class="label">Pekerjaan</div>
            <div class="value">{{ $quote->title }}</div>
        </div>
        <div>
            <div class="label">Tanggal</div>
            <div class="value">{{ $quote->issue_date->translatedFormat('d F Y') }}</div>
        </div>
        @if ($quote->valid_until)
            <div>
                <div class="label">Berlaku sampai</div>
                <div class="value">{{ $quote->valid_until->translatedFormat('d F Y') }}</div>
            </div>
        @endif
    </div>

    <x-print-lines :document="$quote" />

    <div class="sums">
        <div class="grand"><span>Total</span><span>{{ \App\Support\Rupiah::format($quote->total) }}</span></div>
    </div>

    @if ($quote->notes)
        <div class="note">{{ $quote->notes }}</div>
    @endif
    @if ($quote->creator)
        <div class="grid"><div><div class="label">Disiapkan oleh</div><div class="value">{{ $quote->creator->name }}</div></div></div>
    @endif
@endsection
