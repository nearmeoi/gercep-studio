@extends('layouts.print')

@php
    use App\Support\Rupiah;

    $client = $entry->invoice?->client ?? $entry->project?->client;
@endphp

@section('title', 'Kwitansi '.$entry->receiptNumber())
@section('back', $entry->invoice_id ? route('finance.invoices.show', $entry->invoice_id) : ($entry->project_id ? route('projects.archive', $entry->project_id) : route('finance.transactions.index')))

@section('doc')
    <h1>Kwitansi</h1>
    <p>{{ $entry->receiptNumber() }}</p>
@endsection

@section('content')
    <div class="grid">
        <div>
            <div class="label">Sudah terima dari</div>
            <div class="value">{{ $client?->company ?: ($client?->name ?? '................................') }}<small>{{ $client?->company ? $client->name : '' }}</small></div>
        </div>
        <div>
            <div class="label">Tanggal</div>
            <div class="value">{{ $entry->entry_date->translatedFormat('d F Y') }}</div>
        </div>
        <div style="grid-column: 1 / -1">
            <div class="label">Untuk pembayaran</div>
            <div class="value">{{ $entry->invoice ? $entry->invoice->title : $entry->label }}@if ($entry->invoice)<small>Tagihan {{ $entry->invoice->number }}</small>@endif</div>
        </div>
        <div style="grid-column: 1 / -1">
            <div class="label">Terbilang</div>
            <div class="value">{{ ucfirst(Rupiah::words($entry->nominal)) }} rupiah</div>
        </div>
    </div>

    <div class="sums">
        <div class="grand"><span>Jumlah</span><span>{{ Rupiah::format($entry->nominal) }}</span></div>
    </div>

    <div class="grid">
        <div>@if ($entry->account)<div class="label">Diterima di</div><div class="value">{{ $entry->account->name }}</div>@endif</div>
        <div style="text-align: center">
            <div class="label">Penerima</div>
            <div style="height: 72px"></div>
            <div class="value" style="border-top: 1px solid #d3c8e6; padding-top: 6px">{{ $company['company_name'] }}</div>
        </div>
    </div>
@endsection
