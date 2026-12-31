@extends('layouts.app')

@section('title', 'Ringkasan keuangan')
@section('section', 'Keuangan')

@php
    $thisMonth = collect($monthly)->last();
    $rupiah = fn ($value) => \App\Support\Rupiah::format($value);
@endphp

@section('content')
<div class="space-y-5">
    <x-page-header title="Ringkasan keuangan">
        <a href="{{ route('finance.transactions.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Catat transaksi</a>
    </x-page-header>

    <section class="{{ $accounts->isEmpty() ? 'card p-6' : 'app-hero p-6 sm:p-8' }}" data-tour="finance-summary">
        @if ($accounts->isEmpty())
            <p class="text-[13.5px] leading-6 text-muted">Tambahkan rekening agar saldo uang perusahaan terlihat di sini.</p>
            <a href="{{ route('finance.accounts.index') }}" class="btn-secondary mt-3">Tambah rekening</a>
        @else
            <img src="{{ asset('images/brand/logo-white.svg') }}" alt="" class="hero-mark">
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="hero-sub text-[14px] font-medium">Uang perusahaan sekarang</p>
                    <p class="mt-1 text-[32px] font-bold leading-none tracking-[-0.035em] tabular-nums sm:text-[42px] {{ $accounts->sum('balance') < 0 ? 'text-[#FFC9C2]' : 'text-white' }}" data-count-up>{{ $rupiah($accounts->sum('balance')) }}</p>
                </div>
                <dl class="flex gap-8">
                    <div>
                        <dt class="hero-sub text-[13px]">Masuk bulan ini</dt>
                        <dd class="mt-1 text-[17px] font-bold tabular-nums text-[#A6F4CF]">{{ $rupiah($thisMonth['inflow']) }}</dd>
                    </div>
                    <div>
                        <dt class="hero-sub text-[13px]">Keluar bulan ini</dt>
                        <dd class="mt-1 text-[17px] font-bold tabular-nums text-white">{{ $rupiah($thisMonth['outflow']) }}</dd>
                    </div>
                </dl>
            </div>
            <div class="relative mt-6 flex flex-wrap gap-2 text-[13.5px]">
                @foreach ($accounts as $account)
                    <a href="{{ route('finance.transactions.index', ['account_id' => $account->id]) }}" class="hero-chip">{{ $account->name }} <span class="ml-1 font-bold tabular-nums text-white">{{ $rupiah($account->balance) }}</span></a>
                @endforeach
            </div>
        @endif
    </section>

    <div class="grid items-start gap-5 lg:grid-cols-2">
        <section class="card overflow-hidden pb-2">
            <div class="flex items-baseline justify-between gap-3 px-5 pb-2 pt-5">
                <h2 class="card-title">Menunggu dibayar klien</h2>
                <a href="{{ route('finance.invoices.index') }}" class="text-[13.5px] font-semibold text-brand-600 hover:text-brand-700">Semua</a>
            </div>
            @if ($unpaidInvoices->isEmpty())
                <p class="px-5 pb-4 text-[13.5px] text-muted">Tidak ada tagihan yang menunggu pembayaran.</p>
            @else
                <x-finance.invoice-rows :invoices="$unpaidInvoices" compact />
            @endif
        </section>

        <section class="card overflow-hidden pb-2">
            <div class="flex items-baseline justify-between gap-3 px-5 pb-2 pt-5">
                <h2 class="card-title">Harus kita bayar</h2>
                <a href="{{ route('finance.bills.index') }}" class="text-[13.5px] font-semibold text-brand-600 hover:text-brand-700">Semua</a>
            </div>
            @if ($dueBills->isEmpty())
                <p class="px-5 pb-4 text-[13.5px] text-muted">Tidak ada tagihan vendor yang belum dibayar.</p>
            @else
                <x-finance.bill-rows :bills="$dueBills" compact />
            @endif
        </section>
    </div>

    <section class="card p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="card-title">Enam bulan terakhir</h2>
            <div class="flex items-center gap-4 text-[13px] text-muted">
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-brand-500"></span>Masuk</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-brand-200"></span>Keluar &amp; alokasi</span>
            </div>
        </div>
        <div class="mt-6 flex items-end gap-2 sm:gap-4">
            @foreach ($monthly as $month)
                @php $outgoing = $month['outflow'] + $month['allocation']; @endphp
                <div class="flex min-w-0 flex-1 flex-col items-center gap-2" title="{{ $month['label'] }}: masuk {{ $rupiah($month['inflow']) }}, keluar dan alokasi {{ $rupiah($outgoing) }}">
                    <div class="flex h-36 w-full items-end justify-center gap-1">
                        @foreach ([['bg-brand-500', $month['inflow']], ['bg-brand-200', $outgoing]] as [$color, $value])
                            <div class="bar-rise w-3 rounded-t-md sm:w-6 {{ $color }}" style="height: {{ $value > 0 ? max(4, (int) round($value / $month['max'] * 100)) : 1 }}%; animation-delay: {{ $loop->parent->index * 45 }}ms"></div>
                        @endforeach
                    </div>
                    <span class="text-xs font-medium text-muted">{{ $month['label'] }}</span>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
