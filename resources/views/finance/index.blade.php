@extends('layouts.app')

@section('title', 'Ringkasan keuangan')
@section('section', 'Keuangan')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-faint">
                <a href="{{ route('dashboard') }}" class="hover:text-subtle">Beranda</a>
                <span>/</span>
                <span>Keuangan</span>
            </div>
            <h1 class="mt-2 text-[26px] font-semibold tracking-[-0.03em] text-ink">Ringkasan keuangan</h1>
            <p class="mt-1 max-w-2xl text-[13px] text-muted">Saldo, tagihan, dan laba proyek dalam satu tampilan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('finance.transactions.export') }}" class="btn-secondary">
                <x-icon name="download" class="h-4 w-4" />
                Ekspor CSV
            </a>
            <a href="{{ route('finance.transactions.create') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                Transaksi baru
            </a>
        </div>
    </div>

    <x-finance.summary-cards :summary="$summary" tour="finance-summary" />

    <div class="grid items-start gap-4 lg:grid-cols-2 xl:grid-cols-3">
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                <h2 class="card-title">Saldo rekening &amp; kas</h2>
                <a href="{{ route('finance.accounts.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">{{ $accounts->isEmpty() ? 'Tambah rekening' : 'Kelola' }}</a>
            </div>
            @if ($accounts->isEmpty())
                <p class="px-5 py-5 text-[13px] leading-5 text-muted">Tambahkan rekening agar saldo uang perusahaan terlihat di sini.</p>
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($accounts as $account)
                        <a href="{{ route('finance.transactions.index', ['account_id' => $account->id]) }}" class="flex items-center gap-3 px-5 py-3 transition hover:bg-surface-muted">
                            <span class="icon-tile h-8 w-8"><x-icon :name="$account->icon" class="h-4 w-4" /></span>
                            <span class="min-w-0 flex-1 truncate text-[13px] font-semibold text-ink">{{ $account->name }}</span>
                            <span class="text-[13px] font-semibold tabular-nums {{ $account->balance < 0 ? 'text-[var(--danger-text)]' : 'text-ink' }}">{{ \App\Support\Rupiah::format($account->balance) }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="flex items-center justify-between border-t border-line px-5 py-3 text-[13px] font-bold text-ink">
                    <span>Total</span><span class="tabular-nums">{{ \App\Support\Rupiah::format($accounts->sum('balance')) }}</span>
                </div>
            @endif
        </section>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                <h2 class="card-title">Tagihan menunggu dibayar</h2>
                <a href="{{ route('finance.invoices.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Semua tagihan</a>
            </div>
            @if ($unpaidInvoices->isEmpty())
                <p class="px-5 py-5 text-[13px] leading-5 text-muted">Tidak ada tagihan yang menunggu pembayaran klien.</p>
            @else
                <x-finance.invoice-rows :invoices="$unpaidInvoices" compact />
            @endif
        </section>

        <section class="card overflow-hidden lg:col-span-2 xl:col-span-1">
            <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                <h2 class="card-title">Harus kita bayar</h2>
                <a href="{{ route('finance.bills.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Semua tagihan</a>
            </div>
            @if ($dueBills->isEmpty())
                <p class="px-5 py-5 text-[13px] leading-5 text-muted">Tidak ada tagihan vendor yang belum dibayar.</p>
            @else
                <x-finance.bill-rows :bills="$dueBills" compact />
            @endif
        </section>
    </div>

    <div class="grid gap-4 xl:grid-cols-12">
        <div class="min-w-0 space-y-4 xl:col-span-8">
            <section class="card p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="card-title">Arus kas 6 bulan</h2>
                        <p class="mt-0.5 text-xs text-muted">Dana masuk dibanding pengeluaran dan alokasi per bulan.</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-medium text-muted">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-brand-500"></span>Masuk</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-[var(--danger-text)]"></span>Keluar + alokasi</span>
                    </div>
                </div>

                <div class="mt-6 flex items-end gap-2 sm:gap-4">
                    @foreach ($monthly as $month)
                        @php
                            $outgoing = $month['outflow'] + $month['allocation'];
                            $inflowHeight = $month['inflow'] > 0 ? max(4, (int) round($month['inflow'] / $month['max'] * 100)) : 2;
                            $outflowHeight = $outgoing > 0 ? max(4, (int) round($outgoing / $month['max'] * 100)) : 2;
                        @endphp
                        <div class="flex min-w-0 flex-1 flex-col items-center gap-2">
                            <div class="flex h-28 w-full items-end justify-center gap-1 sm:h-32">
                                <div
                                    class="w-2.5 rounded-t bg-brand-500 transition-all sm:w-3.5"
                                    style="height: {{ $inflowHeight }}%"
                                    title="Masuk {{ \App\Support\Rupiah::format($month['inflow']) }}"
                                ></div>
                                <div
                                    class="w-2.5 rounded-t bg-[var(--danger-text)] opacity-75 transition-all sm:w-3.5"
                                    style="height: {{ $outflowHeight }}%"
                                    title="Keluar + alokasi {{ \App\Support\Rupiah::format($outgoing) }}"
                                ></div>
                            </div>
                            <span class="text-xs font-semibold text-muted">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div>
                        <h2 class="card-title">Transaksi terbaru</h2>
                        <p class="mt-0.5 text-xs text-muted">Pemasukan, pengeluaran, dan alokasi lintas proyek.</p>
                    </div>
                    <a href="{{ route('finance.transactions.index') }}" class="btn-secondary btn-sm">
                        Semua transaksi
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
                <x-finance.entry-table :entries="$recent" :viewer="auth()->user()" :show-project="true" :can-manage="true" compact />
            </section>
        </div>

        <div class="min-w-0 space-y-4 xl:col-span-4">
            <section class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="card-title">Proyek paling sehat</h2>
                        <p class="mt-0.5 text-xs text-muted">Diurutkan dari laba tertinggi.</p>
                    </div>
                    <a href="{{ route('finance.projects') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Semua</a>
                </div>

                <div class="mt-4 space-y-3">
                    @forelse ($topProjects as $row)
                        <a href="{{ route('projects.finance', $row['project']) }}" class="block rounded-xl border border-line-soft p-3 transition hover:border-line-strong hover:bg-surface-muted">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-[12.5px] font-semibold text-ink">{{ $row['project']->name }}</p>
                                    <p class="mt-0.5 truncate text-xs text-muted">{{ $row['project']->client?->company ?: $row['project']->client?->name ?? 'Tanpa klien' }}</p>
                                </div>
                                <p class="shrink-0 text-xs font-semibold tabular-nums {{ $row['summary']['profit'] >= 0 ? 'text-[var(--success-text)]' : 'text-[var(--danger-text)]' }}">
                                    {{ \App\Support\Rupiah::short($row['summary']['profit']) }}
                                </p>
                            </div>
                            <div class="mt-2.5 flex items-center gap-2">
                                <div class="progress-track h-1">
                                    <div class="progress-fill" style="width: {{ $row['summary']['paid_percent'] }}%"></div>
                                </div>
                                <span class="shrink-0 text-[11px] font-medium tabular-nums text-faint">{{ $row['summary']['paid_percent'] }}%</span>
                            </div>
                        </a>
                    @empty
                        <p class="text-[12px] text-muted">Belum ada proyek dengan catatan keuangan.</p>
                    @endforelse
                </div>
            </section>

            <section class="card p-5">
                <h2 class="card-title">Pengeluaran per kategori</h2>
                <p class="mt-0.5 text-xs text-muted">Lima kategori pengeluaran terbesar.</p>

                <div class="mt-4 space-y-3">
                    @php
                        $categoryMax = max(1, (int) $categoryBreakdown->max('total'));
                    @endphp
                    @forelse ($categoryBreakdown as $row)
                        <div>
                            <div class="flex items-center justify-between gap-3 text-xs">
                                <span class="truncate font-medium text-subtle">{{ $row->category?->name ?? 'Tanpa kategori' }}</span>
                                <span class="shrink-0 font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::short($row->total) }}</span>
                            </div>
                            <div class="progress-track mt-1.5 h-1">
                                <div class="progress-fill" style="width: {{ max(3, (int) round($row->total / $categoryMax * 100)) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-[12px] text-muted">Belum ada pengeluaran tercatat.</p>
                    @endforelse
                </div>
            </section>

            <section class="card p-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                        <x-icon name="sparkles" class="h-4 w-4" />
                    </span>
                    <div>
                        <p class="text-[12.5px] font-semibold text-ink">Komisi referral dihitung otomatis</p>
                        <p class="mt-1 text-xs leading-5 text-muted">Laba proyek sudah dipotong komisi. Uangnya baru keluar dari rekening saat komisi ditandai dibayar.</p>
                        <a href="{{ route('referrals.index') }}" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700">
                            Buka komisi referral
                            <x-icon name="arrow-right" class="h-3 w-3" />
                        </a>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
