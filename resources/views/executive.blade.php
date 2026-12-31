@extends('layouts.app')

@section('title', 'Dashboard')
@section('section', 'Dashboard')

@php
    $rupiah = fn ($value) => \App\Support\Rupiah::format($value);
    $short = fn ($value) => \App\Support\Rupiah::short($value);
    $states = ['late' => ['badge-red', 'alert-circle'], 'behind' => ['badge-amber', 'clock'], 'ok' => ['badge-green', 'check']];
    $interestMax = max(1, $pipeline['interests']->max('count'));
@endphp

@section('content')
<div class="space-y-5">
    <x-page-header title="Dashboard" :description="'Keadaan studio per '.today()->translatedFormat('d F Y')" />

    @if ($money)
        @php
            $now = $money['months']->last();
            $before = $money['months'][$money['months']->count() - 2];
            $change = $now['profit'] - $before['profit'];
        @endphp
        <section class="app-hero p-6 sm:p-8" aria-label="Uang">
            <img src="{{ asset('images/brand/logo-white.svg') }}" alt="" class="hero-mark">
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="hero-sub text-[14px] font-medium">Laba {{ $now['name'] }}</p>
                    <p class="mt-1 text-[32px] font-bold leading-none tracking-[-0.035em] tabular-nums sm:text-[42px] {{ $now['profit'] < 0 ? 'text-[#FFC9C2]' : 'text-white' }}" data-count-up>{{ $rupiah($now['profit']) }}</p>
                    <p class="hero-sub mt-2.5 text-[13.5px]">{{ $change === 0 ? 'Sama dengan' : $short(abs($change)).($change > 0 ? ' lebih tinggi dari ' : ' lebih rendah dari ') }}{{ $before['name'] }}</p>
                </div>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4">
                    <div>
                        <dt class="hero-sub text-[13px]">Uang di rekening</dt>
                        <dd class="mt-1 text-[17px] font-bold tabular-nums text-white">{{ $rupiah($money['balance']) }}</dd>
                    </div>
                    <div>
                        <dt class="hero-sub text-[13px]">Belum dibayar klien</dt>
                        <dd class="mt-1 text-[17px] font-bold tabular-nums text-white">{{ $rupiah($money['receivable']) }}</dd>
                    </div>
                </dl>
            </div>
        </section>
    @endif

    <div class="grid gap-5 lg:grid-cols-12">
        @if ($money)
            <section class="card p-5 lg:col-span-7">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="card-title">Uang masuk dan keluar</h2>
                    <div class="flex items-center gap-4 text-[13px] text-muted" aria-hidden="true">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[var(--chart-in)]"></span>Masuk</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[var(--chart-out)]"></span>Keluar</span>
                    </div>
                </div>
                <div class="chart" aria-hidden="true">
                    @foreach ($money['months'] as $month)
                        <div class="chart-column" tabindex="-1">
                            <div class="chart-bars">
                                @foreach (['in' => $month['income'], 'out' => $month['expense']] as $series => $value)
                                    <span class="bar-rise" style="height: {{ $value > 0 ? max(2, round($value / $money['max'] * 100, 1)) : 0 }}%; background: var(--chart-{{ $series }}); animation-delay: {{ $loop->parent->index * 45 }}ms"></span>
                                @endforeach
                            </div>
                            <span class="text-xs font-medium text-muted">{{ $month['label'] }}</span>
                            <div class="chart-tip">
                                <p class="mb-1.5 font-bold text-ink">{{ $month['name'] }}</p>
                                <p><i style="background: var(--chart-in)"></i>Masuk <b>{{ $rupiah($month['income']) }}</b></p>
                                <p><i style="background: var(--chart-out)"></i>Keluar <b>{{ $rupiah($month['expense']) }}</b></p>
                                <p><i></i>Laba <b>{{ $rupiah($month['profit']) }}</b></p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <details class="mt-4 text-[13px]">
                    <summary class="cursor-pointer font-semibold text-brand-600">Lihat angkanya</summary>
                    <div class="mt-2 overflow-x-auto">
                        <table class="report-table">
                            <thead><tr><th>Bulan</th><th>Masuk</th><th>Keluar</th><th>Laba</th></tr></thead>
                            <tbody>
                                @foreach ($money['months'] as $month)
                                    <tr><th>{{ $month['name'] }}</th><td>{{ $rupiah($month['income']) }}</td><td>{{ $rupiah($month['expense']) }}</td><td>{{ $rupiah($month['profit']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </section>
        @endif

        <section class="card p-2 {{ $money ? 'lg:col-span-5' : 'lg:col-span-12' }}">
            <h2 class="card-title px-3 pb-2 pt-3">Perlu perhatian</h2>
            <x-attention-list :attention="$attention" :limit="5" />
        </section>

        <section class="card p-2 pb-3 lg:col-span-7">
            <div class="flex items-baseline justify-between gap-3 px-3 pb-2 pt-3">
                <h2 class="card-title">Proyek berjalan</h2>
                <p class="text-[13px] text-muted">{{ $projects->count() }} proyek</p>
            </div>
            @forelse ($projects->take(6) as $row)
                <a @can('view', $row['project']) href="{{ route('projects.show', $row['project']) }}" @endcan class="row-link flex-wrap sm:flex-nowrap">
                    <span class="min-w-0 basis-full sm:flex-1 sm:basis-0">
                        <span class="block truncate text-[14px] font-semibold text-ink">{{ $row['project']->name }}</span>
                        <span class="block truncate text-xs text-muted">{{ $row['project']->manager?->name ?? 'Tanpa manajer' }}{{ $row['project']->deadline ? ' · sampai '.$row['project']->deadline->translatedFormat('d M Y') : '' }}</span>
                    </span>
                    <x-progress-bar :value="$row['project']->progress_percent" show-label class="flex-1 sm:w-36 sm:flex-none" />
                    <span class="badge {{ $states[$row['state']][0] }} shrink-0 sm:w-[142px]"><x-icon :name="$states[$row['state']][1]" class="h-3 w-3 shrink-0" />{{ $row['reason'] }}</span>
                </a>
            @empty
                <p class="px-3 pb-3 text-[13.5px] text-muted">Belum ada proyek yang berjalan.</p>
            @endforelse
            @if ($projects->count() > 6 && auth()->user()->hasModule('projects'))
                <a href="{{ route('projects.index', ['status' => \App\Models\Project::STATUS_BERJALAN]) }}" class="menu-item mt-1 justify-center text-brand-600">Lihat {{ $projects->count() - 6 }} lainnya</a>
            @endif
        </section>

        <section class="card p-5 lg:col-span-5" data-module="sales">
            <h2 class="card-title">Ketertarikan klien</h2>
            <dl class="mt-4 space-y-3">
                @foreach ($pipeline['interests'] as $level)
                    <div class="grid grid-cols-[104px_1fr_24px] items-center gap-3 text-[13.5px]">
                        <dt class="text-muted">@if ($level['key'])<a href="{{ route('clients.index', ['interest' => $level['key']]) }}" class="hover:text-ink">{{ $level['label'] }}</a>@else{{ $level['label'] }}@endif</dt>
                        <dd class="contents">
                            <span class="stage-bar" aria-hidden="true"><span style="width: {{ round($level['count'] / $interestMax * 100) }}%"></span></span>
                            <span class="text-right font-bold tabular-nums text-ink">{{ $level['count'] }}</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
            @if ($pipeline['hot']->isNotEmpty())
                <div class="-mx-3 mt-4 border-t border-line-soft pt-2">
                    @foreach ($pipeline['hot'] as $client)
                        <a href="{{ route('clients.show', $client) }}" class="row-link">
                            <x-avatar :user="null" :name="$client->name" size="h-8 w-8" text="text-[10px]" />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[13.5px] font-semibold text-ink">{{ $client->name }}</span>
                                <span class="block truncate text-xs text-muted">{{ $client->latestFollowUp ? 'Dihubungi '.($client->latestFollowUp->user?->name ?? 'tim').', '.$client->latestFollowUp->follow_up_date->translatedFormat('d M') : 'Belum pernah dihubungi' }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
            <p class="mt-4 border-t border-line-soft pt-3.5 text-[13.5px] text-muted">
                @if ($pipeline['quotes'] > 0)
                    <span class="font-semibold text-ink">{{ $pipeline['quotes'] }} penawaran</span> menunggu jawaban klien{{ $money ? ', senilai '.$rupiah($pipeline['quote_value']) : '' }}.
                @else
                    Tidak ada penawaran yang menunggu jawaban klien.
                @endif
            </p>
        </section>

        <section class="card p-2 pb-3 lg:col-span-12">
            <div class="flex items-baseline justify-between gap-3 px-3 pb-2 pt-3">
                <h2 class="card-title">Tim hari ini</h2>
                <p class="text-[13px] text-muted">{{ $team['present'] }} dari {{ $team['members']->count() }} sudah absen</p>
            </div>
            <div class="grid gap-x-6 lg:grid-cols-2">
                @foreach ($team['members'] as $member)
                    <div class="flex items-center gap-3 px-3 py-2.5">
                        <x-avatar :user="$member['user']" size="h-9 w-9" text="text-[11px]" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[14px] font-semibold text-ink">{{ $member['user']->name }}</p>
                            <p class="text-xs {{ $member['present'] ? 'font-medium text-[var(--success-text)]' : 'text-muted' }}">{{ $member['status'] }}</p>
                        </div>
                        <div class="w-[42%] max-w-[190px]">
                            <span class="stage-bar" aria-hidden="true"><span style="width: {{ round($member['open'] / $team['max'] * 100) }}%"></span></span>
                            <p class="mt-1.5 text-xs text-muted">{{ $member['open'] }} tugas terbuka @if ($member['late'] > 0)<span class="font-semibold text-[var(--danger-text)]">· {{ $member['late'] }} telat</span>@endif</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
