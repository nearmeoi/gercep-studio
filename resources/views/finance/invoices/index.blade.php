@extends('layouts.app')

@section('title', 'Tagihan klien')
@section('section', 'Keuangan')

@section('content')
<div class="space-y-5">
    <x-page-header title="Tagihan klien" :crumbs="['Keuangan' => route('finance.index')]" description="Siapa yang belum membayar, berapa, dan kapan jatuh temponya.">
        <a href="{{ route('finance.invoices.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Tagihan baru</a>
    </x-page-header>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
        <x-stat label="Belum dibayar klien" :value="\App\Support\Rupiah::format($stats['unpaid'])" :hint="$stats['unpaid_count'].' tagihan terkirim'" icon="clock" />
        <x-stat label="Lewat jatuh tempo" :value="\App\Support\Rupiah::format($stats['overdue'])" :hint="$stats['overdue_count'] > 0 ? $stats['overdue_count'].' tagihan perlu diingatkan' : 'Tidak ada yang terlambat'" icon="alert-triangle" :tone="$stats['overdue_count'] > 0 ? 'red' : null" :href="route('finance.invoices.index', ['status' => 'terlambat'])" />
        <x-stat label="Masih draf" :value="$stats['draft_count']" hint="Belum dikirim ke klien" icon="file-text" class="col-span-2 lg:col-span-1" :href="route('finance.invoices.index', ['status' => 'draft'])" />
    </div>

    @if ($readyMilestones->isNotEmpty())
        <section class="card scroll-mt-20" id="siap-ditagih">
            <div class="border-b border-line-soft px-5 py-4">
                <h2 class="card-title">Siap ditagih</h2>
                <p class="mt-0.5 text-xs text-muted">Tahap yang sudah disetujui klien dan belum punya tagihan.</p>
            </div>
            <div class="divide-y divide-line-soft">
                @foreach ($readyMilestones as $milestone)
                    <div class="flex flex-wrap items-center gap-3 px-5 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-[13.5px] font-semibold text-ink">{{ $milestone->title }}</p>
                            <p class="text-xs text-muted">{{ $milestone->project->name }} · disetujui {{ $milestone->approved_at->translatedFormat('d M Y') }}</p>
                        </div>
                        <p class="text-[13.5px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($milestone->amount) }}</p>
                        <a href="{{ route('finance.invoices.create', ['milestone_id' => $milestone->id]) }}" class="btn-secondary btn-sm">Buat tagihan</a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line-soft px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            <x-filter-tabs :options="['' => 'Semua'] + \App\Models\Invoice::DISPLAY_STATUSES" :current="$status" route="finance.invoices.index" :query="['q' => $term]" />
            <x-search-box :action="route('finance.invoices.index')" :value="$term" placeholder="Cari nomor, judul, klien" :hidden="['status' => $status]" class="lg:shrink-0" />
        </div>
        @if ($invoices->isEmpty())
            <x-empty-state icon="receipt" :title="$term !== '' || $status !== '' ? 'Tidak ada yang cocok' : 'Belum ada tagihan'" :description="$term !== '' || $status !== '' ? 'Coba saringan atau kata kunci lain.' : 'Buat tagihan pertama, lalu catat pembayarannya di sini.'">
                @if ($term === '' && $status === '')
                    <a href="{{ route('finance.invoices.create') }}" class="btn-secondary btn-sm">Buat tagihan</a>
                @endif
            </x-empty-state>
        @else
            <x-finance.invoice-rows :invoices="$invoices" />
            @if ($invoices->hasPages())
                <div class="border-t border-line-soft px-5 py-3">{{ $invoices->links() }}</div>
            @endif
        @endif
    </section>
</div>
@endsection
