@extends('layouts.app')

@section('title', 'Transaksi keuangan')
@section('section', 'Keuangan')

@section('content')
@php
    $exportParams = array_filter($filters, fn ($value) => $value !== null && $value !== '');
@endphp
<div class="space-y-5">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-faint">
                <a href="{{ route('dashboard') }}" class="hover:text-subtle">Beranda</a>
                <span>/</span>
                <a href="{{ route('finance.index') }}" class="hover:text-subtle">Keuangan</a>
                <span>/</span>
                <span>Transaksi</span>
            </div>
            <h1 class="mt-2 text-[26px] font-semibold tracking-[-0.03em] text-ink">Transaksi keuangan</h1>
            <p class="mt-1 max-w-2xl text-[13px] text-muted">Semua dana masuk, pengeluaran, dan alokasi cadangan — termasuk transaksi non-proyek.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('finance.transactions.export', $exportParams) }}" class="btn-secondary">
                <x-icon name="download" class="h-4 w-4" />
                Ekspor CSV
            </a>
            <a href="{{ route('finance.transactions.create') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                Transaksi baru
            </a>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-2 sm:gap-3">
        <div class="card p-3 sm:p-3.5">
            <p class="text-[11px] font-bold uppercase tracking-[0.06em] text-muted sm:text-[11px] sm:tracking-[0.08em]">Dana masuk</p>
            <p class="mt-1.5 whitespace-nowrap text-[12px] font-semibold tabular-nums text-[var(--success-text)] sm:text-[15px]">{{ \App\Support\Rupiah::format($totals['inflow']) }}</p>
        </div>
        <div class="card p-3 sm:p-3.5">
            <p class="text-[11px] font-bold uppercase tracking-[0.06em] text-muted sm:text-[11px] sm:tracking-[0.08em]">Pengeluaran</p>
            <p class="mt-1.5 whitespace-nowrap text-[12px] font-semibold tabular-nums text-[var(--danger-text)] sm:text-[15px]">{{ \App\Support\Rupiah::format($totals['outflow']) }}</p>
        </div>
        <div class="card p-3 sm:p-3.5">
            <p class="text-[11px] font-bold uppercase tracking-[0.06em] text-muted sm:text-[11px] sm:tracking-[0.08em]">Alokasi</p>
            <p class="mt-1.5 whitespace-nowrap text-[12px] font-semibold tabular-nums text-[var(--warning-text)] sm:text-[15px]">{{ \App\Support\Rupiah::format($totals['allocation']) }}</p>
        </div>
    </div>

    <div class="card p-3">
        <form method="GET" action="{{ route('finance.transactions.index') }}" class="grid gap-2 md:grid-cols-2 min-[1400px]:grid-cols-8">
            <div class="min-w-0 min-[1400px]:col-span-2">
                <label for="q" class="sr-only">Cari transaksi</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-faint" />
                    <input id="q" name="q" type="search" value="{{ $filters['q'] }}" class="input pl-9" placeholder="Cari label, proyek, kategori...">
                </div>
            </div>

            <div class="min-w-0">
                <label for="type" class="sr-only">Jenis</label>
                <select id="type" name="type" class="select pl-2.5 pr-8">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Models\FinanceEntry::TYPES as $value => $label)
                        <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-0">
                <label for="project_id" class="sr-only">Proyek</label>
                <select id="project_id" name="project_id" class="select pl-2.5 pr-8">
                    <option value="">Semua proyek</option>
                    <option value="none" @selected($filters['project_id'] === 'none')>Non-proyek</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((string) $filters['project_id'] === (string) $project->id)>{{ $project->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-0">
                <label for="category_id" class="sr-only">Kategori</label>
                <select id="category_id" name="category_id" class="select pl-2.5 pr-8">
                    <option value="">Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-0">
                <label for="account_id" class="sr-only">Rekening</label>
                <select id="account_id" name="account_id" class="select pl-2.5 pr-8">
                    <option value="">Semua rekening</option>
                    <option value="none" @selected($filters['account_id'] === 'none')>Belum dipilih</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((string) $filters['account_id'] === (string) $account->id)>{{ $account->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex min-w-0 items-center gap-2 min-[1400px]:col-span-2">
                <input name="date_from" type="date" value="{{ $filters['date_from'] }}" class="input w-full min-w-0 tabular-nums" aria-label="Dari tanggal">
                <span class="text-faint">–</span>
                <input name="date_to" type="date" value="{{ $filters['date_to'] }}" class="input w-full min-w-0 tabular-nums" aria-label="Sampai tanggal">
            </div>

            <div class="flex items-center gap-2 md:col-span-2 min-[1400px]:col-span-8 min-[1400px]:justify-end">
                @if ($exportParams !== [])
                    <a href="{{ route('finance.transactions.index') }}" class="btn-ghost btn-sm">Reset</a>
                @endif
                <button type="submit" class="btn-secondary btn-sm">
                    <x-icon name="filter" class="h-3.5 w-3.5" />
                    Terapkan filter
                </button>
            </div>
        </form>
    </div>

    <section class="card overflow-hidden" data-tour="finance-transactions">
        <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
            <div>
                <h2 class="card-title">Daftar transaksi</h2>
                <p class="mt-0.5 text-xs text-muted">{{ number_format($totals['count'], 0, ',', '.') }} transaksi sesuai filter.</p>
            </div>
            <span class="badge">{{ $entries->total() }} baris</span>
        </div>

        <x-finance.entry-table :entries="$entries" :viewer="auth()->user()" :show-project="true" :can-manage="true" />

        @if ($entries->hasPages())
            <div class="border-t border-line-soft px-5 py-3">
                {{ $entries->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
