@extends('layouts.app')

@section('title', 'Keuangan per proyek')
@section('section', 'Keuangan')

@section('content')
@php
    $finance = app(\App\Services\FinanceService::class);
@endphp
<div class="space-y-5">
    <div class="flex items-center justify-between gap-3">
        <div>
            <x-back :href="route('finance.index')" label="Keuangan" />
            <h1 class="page-title">Keuangan per proyek</h1>
        </div>
    </div>

    <x-finance.summary-cards :summary="$summary" />

    <x-filter-bar :action="route('finance.projects')" :value="$q" placeholder="Cari proyek atau klien" :fields="['status']">
        <select name="status" class="select" aria-label="Status">
            <option value="">Semua status</option>
            @foreach (\App\Models\Project::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </x-filter-bar>
    <section class="card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
            <div>
                <h2 class="card-title">Ringkasan proyek</h2>
                <p class="mt-0.5 text-xs text-muted">{{ $projects->total() }} proyek dalam cakupan filter.</p>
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
                            <th class="px-4 py-2.5 text-right">Sisa kontrak</th>
                            <th class="px-4 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($projects as $project)
                            @php $row = $finance->forAggregatedProject($project); @endphp
                            <tr class="table-row">
                                <td class="px-4 py-3">
                                    <div class="flex items-start gap-2.5">
                                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface-hover text-xs font-bold text-subtle">
                                            {{ strtoupper(mb_substr($project->name, 0, 2)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <a href="{{ route('projects.finance', $project) }}" class="truncate text-[13.5px] font-semibold text-ink hover:text-brand-600">{{ $project->name }}</a>
                                                <x-status-badge type="project" :status="$project->status" />
                                                @if ($project->client?->isReferral())
                                                    <span class="badge badge-purple">Referral</span>
                                                @endif
                                            </div>
                                            <p class="mt-0.5 truncate text-xs text-muted">{{ $project->client?->company ?: $project->client?->name ?? 'Tanpa klien' }}</p>
                                            <div class="mt-1.5 flex items-center gap-2">
                                                <div class="progress-track h-1 w-24">
                                                    <div class="progress-fill" style="width: {{ $row['paid_percent'] }}%"></div>
                                                </div>
                                                <span class="text-xs font-medium tabular-nums text-faint">{{ $row['paid_percent'] }}% masuk</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-[13px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($row['contract']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-[13px] font-semibold tabular-nums text-[var(--success-text)]">{{ \App\Support\Rupiah::format($row['inflow']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-[13px] font-semibold tabular-nums text-[var(--danger-text)]">{{ \App\Support\Rupiah::format($row['expense']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-[13px] font-semibold tabular-nums {{ $row['profit'] >= 0 ? 'text-ink' : 'text-[var(--danger-text)]' }}">{{ \App\Support\Rupiah::format($row['profit']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-[13px] font-semibold tabular-nums {{ $row['outstanding'] > 0 ? 'text-[var(--warning-text)]' : 'text-muted' }}">{{ \App\Support\Rupiah::format($row['outstanding']) }}</td>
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
