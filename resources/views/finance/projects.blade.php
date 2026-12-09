@extends('layouts.app')

@section('title', 'Keuangan per proyek')
@section('section', 'Keuangan')

@section('content')
@php
    $finance = app(\App\Services\FinanceService::class);
@endphp
<div class="space-y-5">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
                <a href="{{ route('portal') }}" class="hover:text-subtle">Gercep Studio</a>
                <span>/</span>
                <a href="{{ route('finance.index') }}" class="hover:text-subtle">Keuangan</a>
                <span>/</span>
                <span>Per proyek</span>
            </div>
            <h1 class="mt-2 text-[26px] font-semibold tracking-[-0.03em] text-ink">Keuangan per proyek</h1>
            <p class="mt-1 max-w-2xl text-[13px] text-muted">Bandingkan nilai kontrak, dana masuk, biaya, laba, dan sisa tagihan setiap proyek.</p>
        </div>
        <a href="{{ route('finance.transactions.export') }}" class="btn-secondary self-start lg:self-auto">
            <x-icon name="download" class="h-4 w-4" />
            Ekspor semua transaksi
        </a>
    </div>

    <x-finance.summary-cards :summary="$summary" />

    <div class="card p-3">
        <form method="GET" action="{{ route('finance.projects') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-faint" />
                <input name="q" type="search" value="{{ $q }}" class="input pl-9" placeholder="Cari nama proyek atau klien...">
            </div>
            <select name="status" class="select sm:w-48">
                <option value="">Semua status</option>
                @foreach (\App\Models\Project::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-secondary">
                <x-icon name="filter" class="h-4 w-4" />
                Filter
            </button>
        </form>
    </div>

    <section class="card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
            <div>
                <h2 class="card-title">Ringkasan proyek</h2>
                <p class="mt-0.5 text-[11px] text-muted">{{ $projects->total() }} proyek dalam cakupan filter.</p>
            </div>
            <span class="badge"><x-icon name="folder" class="h-3 w-3" />{{ $projects->count() }} tampil</span>
        </div>

        @if ($projects->isEmpty())
            <x-empty-state icon="folder" title="Tidak ada proyek" description="Ubah filter atau buat proyek terlebih dahulu untuk mulai mencatat keuangan." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[960px] text-left">
                    <thead>
                        <tr class="table-head">
                            <th class="px-4 py-2.5">Proyek</th>
                            <th class="px-4 py-2.5 text-right">Nilai kontrak</th>
                            <th class="px-4 py-2.5 text-right">Dana masuk</th>
                            <th class="px-4 py-2.5 text-right">Keluar + alokasi</th>
                            <th class="px-4 py-2.5 text-right">Laba</th>
                            <th class="px-4 py-2.5 text-right">Sisa tagihan</th>
                            <th class="px-4 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($projects as $project)
                            @php $row = $finance->forAggregatedProject($project); @endphp
                            <tr class="table-row">
                                <td class="px-4 py-3">
                                    <div class="flex items-start gap-2.5">
                                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface-hover text-[10px] font-bold text-subtle">
                                            {{ strtoupper(mb_substr($project->name, 0, 2)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <a href="{{ route('projects.finance', $project) }}" class="truncate text-[12.5px] font-semibold text-ink hover:text-brand-600">{{ $project->name }}</a>
                                                <x-status-badge type="project" :status="$project->status" />
                                                @if ($project->client?->isReferral())
                                                    <span class="badge bg-[var(--warning-soft)] text-[var(--warning-text)]">Referral</span>
                                                @endif
                                            </div>
                                            <p class="mt-0.5 truncate text-[10.5px] text-muted">{{ $project->client?->company ?: $project->client?->name ?? 'Tanpa klien' }}</p>
                                            <div class="mt-1.5 flex items-center gap-2">
                                                <div class="progress-track h-1 w-24">
                                                    <div class="progress-fill" style="width: {{ $row['paid_percent'] }}%"></div>
                                                </div>
                                                <span class="text-[9.5px] font-medium tabular-nums text-faint">{{ $row['paid_percent'] }}% masuk</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-[12px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($row['contract']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-[12px] font-semibold tabular-nums text-[var(--success-text)]">{{ \App\Support\Rupiah::format($row['inflow']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-[12px] font-semibold tabular-nums text-[var(--danger-text)]">{{ \App\Support\Rupiah::format($row['expense']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-[12px] font-semibold tabular-nums {{ $row['profit'] >= 0 ? 'text-ink' : 'text-[var(--danger-text)]' }}">{{ \App\Support\Rupiah::format($row['profit']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-[12px] font-semibold tabular-nums {{ $row['outstanding'] > 0 ? 'text-[var(--warning-text)]' : 'text-muted' }}">{{ \App\Support\Rupiah::format($row['outstanding']) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('projects.finance', $project) }}" class="btn-secondary btn-sm">
                                        Detail
                                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($projects->hasPages())
            <div class="border-t border-line-soft px-5 py-3">
                {{ $projects->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
