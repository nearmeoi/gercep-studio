@extends('layouts.app')

@section('title', 'Transaksi keuangan')
@section('section', 'Keuangan')

@section('content')
@php
    $exportParams = array_filter($filters, fn ($value) => $value !== null && $value !== '');
@endphp
<div class="space-y-5">
    <div class="flex items-center justify-between gap-3">
        <div>
            <x-back :href="route('finance.index')" label="Keuangan" />
            <h1 class="page-title">Transaksi</h1>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
            <a href="{{ route('finance.transactions.create') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                Transaksi baru
            </a>
            <x-more-menu>
                <a href="{{ route('finance.transactions.export', $exportParams) }}" class="menu-item"><x-icon name="download" class="h-4 w-4 text-faint" />Ekspor CSV</a>
            </x-more-menu>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-2 sm:gap-3">
        <div class="card p-3 sm:p-3.5">
            <p class="text-xs font-medium text-muted">Dana masuk</p>
            <p class="mt-1.5 whitespace-nowrap text-[13px] font-semibold tabular-nums text-[var(--success-text)] sm:text-[15px]">{{ \App\Support\Rupiah::format($totals['inflow']) }}</p>
        </div>
        <div class="card p-3 sm:p-3.5">
            <p class="text-xs font-medium text-muted">Pengeluaran</p>
            <p class="mt-1.5 whitespace-nowrap text-[13px] font-semibold tabular-nums text-[var(--danger-text)] sm:text-[15px]">{{ \App\Support\Rupiah::format($totals['outflow']) }}</p>
        </div>
        <div class="card p-3 sm:p-3.5">
            <p class="text-xs font-medium text-muted">Alokasi</p>
            <p class="mt-1.5 whitespace-nowrap text-[13px] font-semibold tabular-nums text-[var(--warning-text)] sm:text-[15px]">{{ \App\Support\Rupiah::format($totals['allocation']) }}</p>
        </div>
    </div>

    <x-filter-bar :action="route('finance.transactions.index')" :value="$filters['q']" placeholder="Cari transaksi" :fields="['type', 'project_id', 'category_id', 'account_id', 'date_from', 'date_to']">
        <select name="type" class="select" aria-label="Jenis">
            <option value="">Semua jenis</option>
            @foreach (\App\Models\FinanceEntry::TYPES as $value => $label)
                <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="project_id" class="select" aria-label="Proyek">
            <option value="">Semua proyek</option>
            <option value="none" @selected($filters['project_id'] === 'none')>Non-proyek</option>
            @foreach ($projects as $project)
                <option value="{{ $project->id }}" @selected((string) $filters['project_id'] === (string) $project->id)>{{ $project->name }}</option>
            @endforeach
        </select>
        <select name="category_id" class="select" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="account_id" class="select" aria-label="Rekening">
            <option value="">Semua rekening</option>
            <option value="none" @selected($filters['account_id'] === 'none')>Belum dipilih</option>
            @foreach ($accounts as $account)
                <option value="{{ $account->id }}" @selected((string) $filters['account_id'] === (string) $account->id)>{{ $account->name }}</option>
            @endforeach
        </select>
        <div class="grid grid-cols-2 gap-2">
            <label class="label mb-0">Dari<input name="date_from" type="date" value="{{ $filters['date_from'] }}" class="input mt-1 px-2.5 tabular-nums"></label>
            <label class="label mb-0">Sampai<input name="date_to" type="date" value="{{ $filters['date_to'] }}" class="input mt-1 px-2.5 tabular-nums"></label>
        </div>
    </x-filter-bar>
    <section class="card overflow-hidden" data-tour="finance-transactions">
        <x-finance.entry-table :entries="$entries" :viewer="auth()->user()" :show-project="true" :can-manage="true" />

        @if ($entries->hasPages())
            <div class="border-t border-line-soft px-5 py-3">
                {{ $entries->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
