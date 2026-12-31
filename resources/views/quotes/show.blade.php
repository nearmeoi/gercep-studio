@extends('layouts.app')

@section('title', $quote->number)
@section('section', 'Penjualan')

@section('content')
<div class="space-y-5">
    <x-page-header :title="$quote->number" :crumbs="['Penawaran' => route('quotes.index')]" :description="$quote->title">
        <x-slot:badge><x-status-badge type="quote" :status="$quote->status" /></x-slot:badge>
        <a href="{{ route('quotes.print', $quote) }}" class="btn-secondary"><x-icon name="printer" class="h-4 w-4" />Cetak / PDF</a>
        @if ($quote->isOpen())
            <a href="{{ route('quotes.edit', $quote) }}" class="btn-secondary"><x-icon name="pencil" class="h-4 w-4" />Ubah</a>
        @endif
    </x-page-header>

    <div class="grid items-start gap-4 xl:grid-cols-12">
        <section class="card min-w-0 overflow-hidden xl:col-span-8">
            <h2 class="card-title border-b border-line-soft px-5 py-4">Rincian harga</h2>
            <x-line-table :document="$quote" />
            @if ($quote->notes)
                <p class="whitespace-pre-line border-t border-line-soft px-5 py-4 text-[13.5px] leading-5 text-muted">{{ $quote->notes }}</p>
            @endif
        </section>

        <aside class="space-y-4 xl:col-span-4">
            <section class="card p-5">
                <h2 class="card-title">Langkah berikutnya</h2>
                @if ($quote->isOpen())
                    <p class="mb-4 mt-1 text-xs leading-5 text-muted">{{ $quote->status === \App\Models\Quote::STATUS_DRAFT ? 'Kirim PDF-nya ke klien, lalu tandai terkirim.' : 'Catat jawaban klien. Bila diterima, status klien otomatis menjadi Deal.' }}</p>
                    <div class="grid gap-2">
                        @php
                            $actions = $quote->status === \App\Models\Quote::STATUS_DRAFT
                                ? ['terkirim' => ['Tandai terkirim', 'send', 'btn-primary']]
                                : ['diterima' => ['Klien menerima', 'check', 'btn-primary'], 'ditolak' => ['Klien menolak', 'x', 'btn-secondary']];
                        @endphp
                        @foreach ($actions as $value => [$label, $icon, $class])
                            <form method="POST" action="{{ route('quotes.status', $quote) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $value }}">
                                <button type="submit" class="{{ $class }} w-full"><x-icon :name="$icon" class="h-4 w-4" />{{ $label }}</button>
                            </form>
                        @endforeach
                    </div>
                @elseif ($quote->status === \App\Models\Quote::STATUS_DITERIMA)
                    @if ($quote->project)
                        <p class="mt-1 text-[13.5px] leading-5 text-muted">Sudah menjadi proyek <span class="font-semibold text-ink">{{ $quote->project->name }}</span>.</p>
                        @can('view', $quote->project)
                            <a href="{{ route('projects.show', $quote->project) }}" class="btn-secondary mt-4 w-full">Buka proyek<x-icon name="arrow-right" class="h-4 w-4" /></a>
                        @endcan
                    @else
                        <p class="mb-4 mt-1 text-xs leading-5 text-muted">Rincian penawaran akan menjadi ruang lingkup proyek.</p>
                        <form method="POST" action="{{ route('quotes.convert', $quote) }}">
                            @csrf
                            <button type="submit" class="btn-primary w-full"><x-icon name="rocket" class="h-4 w-4" />Jadikan proyek</button>
                        </form>
                    @endif
                @else
                    <p class="mt-1 text-[13.5px] leading-5 text-muted">Penawaran ini ditolak. Anda bisa membuat penawaran baru dengan harga atau lingkup berbeda.</p>
                    <a href="{{ route('quotes.create', ['client_id' => $quote->client_id]) }}" class="btn-secondary mt-4 w-full">Buat penawaran baru</a>
                @endif
            </section>

            <section class="card p-5">
                <h2 class="card-title mb-4">Informasi</h2>
                <x-detail-list :items="[
                    'Klien' => [$quote->client->company ?: $quote->client->name, route('clients.show', $quote->client)],
                    'Tanggal' => $quote->issue_date->translatedFormat('d M Y'),
                    'Berlaku sampai' => $quote->valid_until?->translatedFormat('d M Y'),
                    'Dibuat oleh' => $quote->creator?->name,
                ]" />
            </section>

            @if ($quote->status === \App\Models\Quote::STATUS_DRAFT && (auth()->user()->isAdmin() || $quote->created_by === auth()->id()))
                <x-confirm-form :action="route('quotes.destroy', $quote)" title="Hapus draf ini?" description="Draf belum dikirim ke klien, jadi aman dihapus." label="Hapus draf" />
            @endif
        </aside>
    </div>
</div>
@endsection
