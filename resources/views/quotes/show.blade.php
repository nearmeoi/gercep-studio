@extends('layouts.app')

@section('title', $quote->title)
@section('section', 'Penjualan')

@php
    use App\Models\Quote;
    use App\Support\Rupiah;

    $isFinance = auth()->user()->isFinanceTeam();
    $priced = $quote->total > 0;
    $rejected = $quote->status === Quote::STATUS_DITOLAK;
    $accepted = $quote->status === Quote::STATUS_DITERIMA;
    $sent = $accepted || $quote->status === Quote::STATUS_TERKIRIM;
    $steps = ['Harga' => $priced, 'RAB' => $quote->isBudgeted(), 'Kirim' => $sent, 'Proyek' => $quote->project_id !== null];
    $current = collect($steps)->search(false);
    $canEditBudget = $isFinance && $priced && ($quote->isOpen() || ! $quote->isBudgeted()) && ! $rejected;
    $names = $people->pluck('name', 'id');
@endphp

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <x-page-header :title="$quote->title" :crumbs="[$quote->client->name => route('clients.show', $quote->client)]" :description="$quote->number.' · '.($quote->client->company ?: $quote->client->name)">
        <x-slot:badge>@if ($rejected)<span class="badge badge-red">Tidak jadi</span>@endif</x-slot:badge>
        <x-more-menu>
            @if ($quote->isOpen())<a href="{{ route('quotes.edit', $quote) }}" class="menu-item"><x-icon name="pencil" class="h-4 w-4 text-faint" />Ubah harga</a>@endif
            @if ($priced)<a href="{{ route('quotes.print', $quote) }}" class="menu-item"><x-icon name="printer" class="h-4 w-4 text-faint" />Cetak / PDF</a>@endif
            @if ($quote->status === Quote::STATUS_DRAFT && $quote->canBeDeletedBy(auth()->user()))
                <x-confirm-form :action="route('quotes.destroy', $quote)" title="Hapus calon proyek ini?" description="Belum dikirim ke klien, jadi aman dihapus." label="Hapus" class="menu-item text-[var(--danger-text)]" style="display: flex" />
            @endif
        </x-more-menu>
    </x-page-header>

    {{-- Satu langkah aktif, satu tombol utama. --}}
    <section class="card p-5 sm:p-6">
        <ol class="steps" aria-label="Tahap penawaran">
            @foreach ($steps as $label => $done)
                <li class="{{ $done ? 'is-done' : ($label === $current && ! $rejected ? 'is-now' : '') }}" @if ($label === $current) aria-current="step" @endif><span>@if ($done)<x-icon name="check" class="h-3.5 w-3.5" />@else{{ $loop->iteration }}@endif</span>{{ $label }}</li>
            @endforeach
        </ol>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-line-soft pt-5">
            @if ($rejected)
                <p class="text-[14px] text-muted">Klien tidak melanjutkan yang ini.</p>
            @elseif (! $priced)
                <p class="text-[14px] text-subtle">Mulai dari harga yang akan ditawarkan ke klien.</p>
                <a href="{{ route('quotes.edit', $quote) }}" class="btn-primary">Isi harga</a>
            @elseif (! $quote->isBudgeted() && $quote->isOpen())
                <p class="max-w-md text-[14px] text-subtle">{{ $isFinance ? 'Kunci bayaran tim dan biaya lain di bawah, supaya untungnya pasti sebelum harga disepakati.' : 'Menunggu tim keuangan mengunci anggaran (RAB). Mereka sudah melihatnya di daftar tugas.' }}</p>
                @if ($isFinance)<a href="#rab" class="btn-primary">Isi RAB</a>@endif
            @elseif ($quote->isOpen())
                @php $isDraft = $quote->status === Quote::STATUS_DRAFT; @endphp
                <p class="max-w-sm text-[14px] text-subtle">{{ $isDraft ? 'Harga dan RAB sudah pasti. Kirim PDF-nya ke klien.' : 'Sudah dikirim. Apa jawaban klien?' }}</p>
                <div class="flex flex-wrap gap-2">
                    @if ($isDraft)<a href="{{ route('quotes.print', $quote) }}" class="btn-secondary"><x-icon name="printer" class="h-4 w-4" />PDF</a>@endif
                    @foreach ($isDraft ? ['terkirim' => ['Sudah dikirim', 'btn-primary']] : ['ditolak' => ['Tidak jadi', 'btn-secondary'], 'diterima' => ['Setuju, mulai proyek', 'btn-primary']] as $value => [$label, $class])
                        <form method="POST" action="{{ route('quotes.status', $quote) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $value }}">
                            <button type="submit" class="{{ $class }}">{{ $label }}</button>
                        </form>
                    @endforeach
                </div>
            @elseif ($quote->project)
                <p class="text-[14px] text-subtle">Klien setuju dan proyeknya sudah berjalan.</p>
                <div class="flex flex-wrap gap-2">
                    @if ($quote->isBudgeted() && auth()->user()->can('viewDocuments', $quote->project))<a href="{{ route('projects.archive', $quote->project) }}" class="btn-secondary"><x-icon name="file-text" class="h-4 w-4" />SPK & kontrak</a>@endif
                    @can('view', $quote->project)<a href="{{ route('projects.show', $quote->project) }}" class="btn-primary">Buka proyek<x-icon name="arrow-right" class="h-4 w-4" /></a>@endcan
                </div>
            @else
                <p class="text-[14px] text-subtle">Klien sudah setuju.</p>
                @can('module.projects')
                    <form method="POST" action="{{ route('quotes.convert', $quote) }}">@csrf<button type="submit" class="btn-primary">Mulai proyek</button></form>
                @endcan
            @endif
        </div>
    </section>

    @if ($priced)
        <section class="card overflow-hidden">
            <h2 class="card-title px-5 pb-2 pt-5">Harga untuk klien</h2>
            <x-line-table :document="$quote" />
            @if ($quote->notes)<p class="whitespace-pre-line border-t border-line-soft px-5 py-4 text-[13.5px] leading-6 text-muted">{{ $quote->notes }}</p>@endif
        </section>

        {{-- Bayaran tim dan laba hanya untuk tim keuangan. --}}
        @if ($isFinance)
            <section class="card scroll-mt-20 p-5 sm:p-6" id="rab">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="card-title">RAB</h2>
                    <p class="text-[13px] text-muted">{{ $quote->isBudgeted() ? 'Dikunci '.($quote->budgeter?->name ? $quote->budgeter->name.', ' : '').$quote->budgeted_at->translatedFormat('d M Y') : 'Tidak tampil ke klien maupun staf' }}</p>
                </div>
                @if ($canEditBudget)
                    <x-budget-form :quote="$quote" :people="$people" />
                @else
                    <dl class="mt-4 space-y-2.5 text-[14px]">
                        @foreach ($quote->budgetTeam() as $row)<div class="flex justify-between gap-4"><dt class="text-subtle">{{ $names[$row['user_id']] ?? 'Anggota' }}@if ($row['role'] ?? null)<span class="block text-[13px] text-muted">{{ $row['role'] }}</span>@endif</dt><dd class="font-semibold tabular-nums text-ink">{{ Rupiah::format($row['amount']) }}</dd></div>@endforeach
                        @foreach ($quote->budgetCosts() as $row)<div class="flex justify-between gap-4"><dt class="text-subtle">{{ $row['description'] }}</dt><dd class="font-semibold tabular-nums text-ink">{{ Rupiah::format($row['amount']) }}</dd></div>@endforeach
                        @if ($quote->commission() > 0)<div class="flex justify-between gap-4"><dt class="text-subtle">Komisi {{ $quote->client->commission_eligible_to }}</dt><dd class="font-semibold tabular-nums text-ink">{{ Rupiah::format($quote->commission()) }}</dd></div>@endif
                        <div class="flex justify-between gap-4 border-t border-line pt-3 text-[15px] font-bold text-ink"><dt>Laba</dt><dd class="tabular-nums {{ $quote->plannedProfit() < 0 ? 'text-[var(--danger-text)]' : '' }}">{{ Rupiah::format($quote->plannedProfit()) }}</dd></div>
                    </dl>
                @endif
            </section>
        @endif
    @endif
</div>
@endsection
