@extends('layouts.app')

@section('title', 'Penawaran')
@section('section', 'Penjualan')

@section('content')
<x-bulk.scope :ids="$quotes->pluck('id')">
    <x-page-header title="Penawaran" :crumbs="['Penjualan' => route('clients.index')]" description="Semua calon proyek, dari baru ide sampai disetujui klien.">
        <a href="{{ route('quotes.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Penawaran baru</a>
    </x-page-header>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
        <x-stat label="Menunggu jawaban" :value="$stats['waiting']" :hint="\App\Support\Rupiah::short($stats['waiting_total']).' sedang ditawarkan'" icon="clock" />
        <x-stat label="Diterima" :value="$stats['accepted']" hint="Sejak awal pencatatan" icon="check-circle" tone="green" />
        <x-stat label="Tingkat diterima" :value="$stats['win_rate'] === null ? '—' : $stats['win_rate'].'%'" hint="Dari yang sudah dijawab" icon="target" class="col-span-2 lg:col-span-1" />
    </div>

    <section class="card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line-soft px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            <x-filter-tabs :options="['' => 'Semua'] + \App\Models\Quote::STATUSES" :current="$needsBudget ? null : $status" route="quotes.index" :query="['q' => $term]" />
            <x-bulk.toolbar class="lg:shrink-0"><x-search-box :action="route('quotes.index')" :value="$term" placeholder="Cari nomor, judul, klien" :hidden="['status' => $status]" /></x-bulk.toolbar>
        </div>
        @if ($needsBudget)
            <p class="border-b border-line-soft px-5 py-3 text-[13.5px] text-muted">Hanya yang menunggu RAB. <a href="{{ route('quotes.index') }}" class="font-semibold text-brand-600">Tampilkan semua</a></p>
        @endif
        @if ($quotes->isEmpty())
            <x-empty-state icon="file-text" :title="$term !== '' || $status !== '' || $needsBudget ? 'Tidak ada yang cocok' : 'Belum ada penawaran'" :description="$term !== '' || $status !== '' ? 'Coba saringan atau kata kunci lain.' : 'Penawaran yang rapi membantu klien lebih cepat bilang ya.'">
                @if ($term === '' && $status === '')
                    <a href="{{ route('quotes.create') }}" class="btn-secondary btn-sm">Buat penawaran</a>
                @endif
            </x-empty-state>
        @else
            <div class="divide-y divide-line-soft">
                @foreach ($quotes as $quote)
                    <div class="flex items-center" :class="has({{ $quote->id }}) && 'bg-brand-50'">
                    <x-bulk.check :id="$quote->id" :label="$quote->title" class="-mr-4 ml-3" />
                    <a href="{{ route('quotes.show', $quote) }}" class="group flex min-w-0 flex-1 items-center gap-4 px-5 py-3.5 transition hover:bg-surface-muted" @click="pick($event, {{ $quote->id }})">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[13.5px] font-semibold text-ink group-hover:text-brand-600">{{ $quote->title }}</p>
                            <p class="mt-0.5 truncate text-xs text-muted">{{ $quote->client->company ?: $quote->client->name }} · {{ $quote->isExpired() ? 'Masa berlaku habis' : $quote->nextStep() }}</p>
                            <p class="mt-1.5 sm:hidden"><x-status-badge type="quote" :status="$quote->status" /></p>
                        </div>
                        <span class="hidden sm:block"><x-status-badge type="quote" :status="$quote->status" /></span>
                        <div class="shrink-0 text-right sm:w-36">
                            <p class="text-[13.5px] font-semibold tabular-nums text-ink">{{ $quote->total > 0 ? \App\Support\Rupiah::format($quote->total) : '—' }}</p>
                            <p class="mt-0.5 text-xs text-muted">{{ $quote->issue_date->translatedFormat('d M Y') }}</p>
                        </div>
                    </a>
                    </div>
                @endforeach
            </div>
            @if ($quotes->hasPages())
                <div class="border-t border-line-soft px-5 py-3">{{ $quotes->links() }}</div>
            @endif
        @endif
    </section>

    <x-bulk.bar :action="route('quotes.bulk')" noun="penawaran">
        <button type="button" class="btn-primary" @click="ask = 'terkirim'">Sudah dikirim</button>
        <button type="button" class="btn-secondary" @click="ask = 'ditolak'">Tidak jadi</button>
        <button type="button" class="btn-secondary" @click="ask = 'hapus'" aria-label="Hapus"><x-icon name="trash" class="h-4 w-4 text-[var(--danger-text)]" /></button>
        <x-slot:dialogs>
            <x-bulk.dialog name="terkirim" title="Tandai terkirim:" noun="penawaran" submit="Sudah dikirim" description="Hanya draf yang harga dan RAB-nya sudah siap. Sisanya akan dilewati." />
            <x-bulk.dialog name="ditolak" title="Tandai tidak jadi:" noun="penawaran" submit="Tidak jadi" danger description="Penawaran yang sudah disetujui klien akan dilewati." />
            <x-bulk.dialog name="hapus" title="Hapus" noun="penawaran" submit="Hapus" danger description="Hanya draf {{ auth()->user()->isAdmin() ? '' : 'buatan Anda ' }}yang terhapus. Sisanya akan dilewati." />
        </x-slot:dialogs>
    </x-bulk.bar>
</x-bulk.scope>
@endsection
