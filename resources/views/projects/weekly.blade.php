@extends('layouts.app')

@section('title', 'Minggu ini · '.$project->name)
@section('section', 'Proyek')

@php
    $weekStart = $report['week_start'];
    $weekEnd = $report['week_end'];
    $isCurrentWeek = $weekStart->isSameWeek(today());
    $prevWeek = $weekStart->copy()->subWeek()->format('Y-m-d');
    $nextWeek = $weekStart->copy()->addWeek()->format('Y-m-d');
    $pendingByPhase = $report['pending']->groupBy('phase');
@endphp

@section('content')
<div class="space-y-5">
    <div>
        <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
            <a href="{{ route('projects.index') }}" class="hover:text-subtle">Proyek</a>
            <span>/</span>
            <a href="{{ route('projects.show', $project) }}" class="max-w-[200px] truncate hover:text-subtle">{{ $project->name }}</a>
            <span>/</span>
            <span>Minggu ini</span>
        </div>
        <div class="mt-2 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-[26px] font-semibold tracking-[-0.03em] text-ink">Minggu ini</h1>
                    <x-status-badge type="project" :status="$project->status" />
                </div>
                <p class="mt-1 text-[13px] text-muted">{{ $project->name }} · {{ $weekStart->translatedFormat('d M') }} – {{ $weekEnd->translatedFormat('d M Y') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('projects.weekly', ['project' => $project, 'week' => $prevWeek]) }}" class="btn-secondary btn-sm" title="Minggu sebelumnya">
                    <x-icon name="chevron-left" class="h-3.5 w-3.5" />
                    Sebelumnya
                </a>
                @unless ($isCurrentWeek)
                    <a href="{{ route('projects.weekly', $project) }}" class="btn-ghost btn-sm">Minggu ini</a>
                @endunless
                <a href="{{ route('projects.weekly', ['project' => $project, 'week' => $nextWeek]) }}" class="btn-secondary btn-sm" title="Minggu berikutnya">
                    Berikutnya
                    <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
                <a href="{{ route('projects.report', ['project' => $project, 'week' => $weekStart->format('Y-m-d')]) }}" class="btn-primary btn-sm">
                    <x-icon name="file-text" class="h-3.5 w-3.5" />
                    Laporan
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-muted">Selesai minggu ini</p>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-success-soft text-[#216E4E]"><x-icon name="check-circle" class="h-4 w-4" /></span>
            </div>
            <p class="mt-3 text-[26px] font-semibold leading-none tabular-nums text-ink">{{ $report['done']->count() }}</p>
            <p class="mt-1.5 text-[10.5px] text-muted">tugas berstatus Done</p>
        </div>
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-muted">Belum selesai</p>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-info-soft text-brand-600"><x-icon name="clock" class="h-4 w-4" /></span>
            </div>
            <p class="mt-3 text-[26px] font-semibold leading-none tabular-nums text-ink">{{ $report['pending']->count() }}</p>
            <p class="mt-1.5 text-[10.5px] text-muted">total tugas terbuka</p>
        </div>
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-muted">Sedang berjalan</p>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-purple-soft text-[#5E4DB2]"><x-icon name="timer" class="h-4 w-4" /></span>
            </div>
            <p class="mt-3 text-[26px] font-semibold leading-none tabular-nums text-ink">{{ $report['in_progress']->count() }}</p>
            <p class="mt-1.5 text-[10.5px] text-muted">tugas in progress</p>
        </div>
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-muted">Terhambat</p>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-danger-soft text-[#AE2E24]"><x-icon name="alert-triangle" class="h-4 w-4" /></span>
            </div>
            <p class="mt-3 text-[26px] font-semibold leading-none tabular-nums {{ $report['blocked']->isNotEmpty() ? 'text-[#AE2E24]' : 'text-ink' }}">{{ $report['blocked']->count() }}</p>
            <p class="mt-1.5 text-[10.5px] text-muted">butuh perhatian</p>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-2">
        <section class="card">
            <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-success-soft text-[#216E4E]">
                        <x-icon name="check-circle" class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="card-title">Selesai minggu ini</h2>
                        <p class="text-[11px] text-muted">{{ $weekStart->translatedFormat('d M') }} – {{ $weekEnd->translatedFormat('d M') }}</p>
                    </div>
                </div>
                <span class="badge badge-green">{{ $report['done']->count() }} tugas</span>
            </div>

            @if ($report['done']->isEmpty())
                <x-empty-state icon="check-circle" title="Belum ada tugas selesai" description="Tugas yang diubah ke status Done minggu ini akan muncul di sini secara otomatis." />
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($report['done'] as $task)
                        <div class="flex items-start gap-3 px-5 py-3.5">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-success-soft text-[#216E4E]">
                                <x-icon name="check" class="h-3 w-3" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('tasks.edit', $task) }}" class="text-[12.5px] font-medium text-ink hover:text-brand-600">{{ $task->title }}</a>
                                <p class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[10px] text-faint">
                                    <span>{{ $task->phase_label }}</span>
                                    @if ($task->assignee)
                                        <span class="flex items-center gap-1"><x-avatar :user="$task->assignee" size="h-4 w-4" text="text-[7px]" />{{ $task->assignee->name }}</span>
                                    @endif
                                    @if ($task->completed_at)
                                        <span class="flex items-center gap-1 text-[#216E4E]"><x-icon name="calendar" class="h-3 w-3" />{{ $task->completed_at->translatedFormat('d M, H:i') }}</span>
                                    @endif
                                </p>
                            </div>
                            <a href="{{ route('tasks.edit', $task) }}" class="icon-btn h-7 w-7 shrink-0" aria-label="Edit tugas">
                                <x-icon name="pencil" class="h-3.5 w-3.5" />
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card">
            <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-info-soft text-brand-600">
                        <x-icon name="clock" class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="card-title">Belum selesai</h2>
                        <p class="text-[11px] text-muted">Dikelompokkan per fase pekerjaan.</p>
                    </div>
                </div>
                <span class="badge badge-gray">{{ $report['pending']->count() }} tugas</span>
            </div>

            @if ($report['pending']->isEmpty())
                <x-empty-state icon="sparkles" title="Semua tugas sudah selesai" description="Tidak ada pekerjaan terbuka untuk proyek ini." />
            @else
                <div class="max-h-[560px] space-y-4 overflow-y-auto px-5 py-4 scrollbar-thin">
                    @foreach (\App\Models\Project::PHASES as $phaseKey => $phaseLabel)
                        @if (isset($pendingByPhase[$phaseKey]))
                            <div>
                                <div class="mb-2 flex items-center gap-2">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted">{{ $phaseLabel }}</p>
                                    <span class="rounded-full bg-[#F1F2F4] px-1.5 text-[9.5px] font-semibold text-muted">{{ $pendingByPhase[$phaseKey]->count() }}</span>
                                    <span class="h-px flex-1 bg-line-soft"></span>
                                </div>
                                <ul class="space-y-1">
                                    @foreach ($pendingByPhase[$phaseKey] as $task)
                                        <li class="flex items-start gap-2.5 rounded-lg px-2 py-1.5 transition hover:bg-[#FAFBFC]">
                                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full {{ $task->status === 'terhambat' ? 'bg-danger' : ($task->status === 'berjalan' ? 'bg-brand-400' : 'bg-[#C1C7D0]') }}"></span>
                                            <div class="min-w-0 flex-1">
                                                <a href="{{ route('tasks.edit', $task) }}" class="text-[11.5px] font-medium leading-5 text-ink hover:text-brand-600">{{ $task->title }}</a>
                                                <p class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[9.5px] text-faint">
                                                    <span>{{ $task->status_label }}</span>
                                                    @if ($task->due_date)
                                                        <span class="{{ $task->isOverdue() ? 'font-semibold text-[#AE2E24]' : '' }}">· {{ $task->due_date->translatedFormat('d M') }}</span>
                                                    @endif
                                                    @if ($task->assignee)
                                                        <span>· {{ $task->assignee->name }}</span>
                                                    @endif
                                                </p>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <div class="card border-dashed bg-[#FAFBFC] p-4">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-start gap-2 text-[11px] leading-5 text-muted">
                <x-icon name="sparkles" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" />
                Laporan mingguan dibuat otomatis dari status dan tanggal penyelesaian tugas. Tidak perlu menulis manual.
            </p>
            <a href="{{ route('projects.report', ['project' => $project, 'week' => $weekStart->format('Y-m-d')]) }}" class="btn-secondary btn-sm shrink-0 self-start sm:self-auto">
                Lihat laporan lengkap
                <x-icon name="arrow-right" class="h-3.5 w-3.5" />
            </a>
        </div>
    </div>
</div>
@endsection
