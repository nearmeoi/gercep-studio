@extends('layouts.app')

@section('title', 'Laporan mingguan · '.$project->name)
@section('section', 'Proyek')

@php
    $weekStart = $report['week_start'];
    $weekEnd = $report['week_end'];
    $isCurrentWeek = $weekStart->isSameWeek(today());
    $prevWeek = $weekStart->copy()->subWeek()->format('Y-m-d');
    $nextWeek = $weekStart->copy()->addWeek()->format('Y-m-d');
@endphp

@section('content')
<div class="space-y-5">
    <x-project-header :project="$project" class="no-print">
        <button type="button" class="btn-secondary" onclick="window.print()"><x-icon name="printer" class="h-4 w-4" />Cetak / PDF</button>
    </x-project-header>

    <div class="no-print">
        <x-project-tabs :project="$project" />
    </div>

    <div class="no-print flex items-center gap-1">
        <h2 class="card-title flex-1">{{ $isCurrentWeek ? 'Minggu ini' : $weekStart->translatedFormat('d M').' – '.$weekEnd->translatedFormat('d M Y') }}</h2>
        @unless ($isCurrentWeek)
            <a href="{{ route('projects.report', $project) }}" class="btn-ghost btn-sm">Minggu ini</a>
        @endunless
        <a href="{{ route('projects.report', ['project' => $project, 'week' => $prevWeek]) }}" class="icon-btn" aria-label="Minggu sebelumnya"><x-icon name="chevron-left" class="h-4 w-4" /></a>
        <a href="{{ route('projects.report', ['project' => $project, 'week' => $nextWeek]) }}" class="icon-btn" aria-label="Minggu berikutnya"><x-icon name="chevron-right" class="h-4 w-4" /></a>
    </div>

    <article class="card overflow-hidden">
        <div class="border-b border-line bg-gradient-to-br from-brand-50/60 via-surface to-surface px-6 py-6 sm:px-8">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <x-brand-mark class="h-7 w-7" />
                        <p class="text-xs font-medium text-brand-600">Gercep Studio · Laporan Mingguan</p>
                    </div>
                    <h2 class="mt-4 text-[24px] font-semibold tracking-[-0.025em] text-ink">{{ $project->name }}</h2>
                    <p class="mt-1 text-[13px] text-muted">
                        Periode {{ $weekStart->translatedFormat('d F Y') }} – {{ $weekEnd->translatedFormat('d F Y') }}
                    </p>
                    <p class="mt-1 text-xs text-faint">Dibuat otomatis pada {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
                </div>
                <div class="flex items-center gap-5 rounded-xl border border-line bg-white p-4">
                    <div>
                        <p class="text-xs font-medium text-faint">Progres total</p>
                        <p class="mt-1 text-[24px] font-semibold leading-none tabular-nums text-ink">{{ $project->progress_percent }}%</p>
                    </div>
                    <div class="h-10 w-px bg-line"></div>
                    <div>
                        <p class="text-xs font-medium text-faint">Status</p>
                        <div class="mt-1.5"><x-status-badge type="project" :status="$project->status" /></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 border-b border-line px-6 py-4 sm:grid-cols-4 sm:px-8">
            <div>
                <p class="text-xs font-medium text-faint">Selesai minggu ini</p>
                <p class="mt-1 text-[20px] font-semibold leading-none tabular-nums text-ink">{{ $report['done']->count() }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-faint">Sedang berjalan</p>
                <p class="mt-1 text-[20px] font-semibold leading-none tabular-nums text-ink">{{ $report['in_progress']->count() }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-faint">Terhambat</p>
                <p class="mt-1 text-[20px] font-semibold leading-none tabular-nums text-[#AE2E24]">{{ $report['blocked']->count() }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-faint">Rencana minggu depan</p>
                <p class="mt-1 text-[20px] font-semibold leading-none tabular-nums text-ink">{{ $report['plan']->count() }}</p>
            </div>
        </div>

        <div class="space-y-7 px-6 py-6 sm:px-8">
            <section>
                <div class="flex items-center gap-2 border-b border-line-soft pb-2">
                    <x-icon name="check" class="h-3.5 w-3.5 shrink-0 text-faint" />
                    <h3 class="text-[13.5px] font-semibold text-ink">Selesai minggu ini</h3>
                    <span class="ml-auto text-xs font-semibold text-faint">{{ $report['done']->count() }} tugas</span>
                </div>
                @if ($report['done']->isEmpty())
                    <p class="mt-3 text-xs italic text-faint">Tidak ada tugas yang diselesaikan pada periode ini.</p>
                @else
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($report['done'] as $task)
                            <li>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[13px] font-medium text-ink">{{ $task->title }}</p>
                                    <p class="text-xs text-faint">
                                        {{ $task->phase_label }}
                                        @if ($task->assignee) · {{ $task->assignee->name }} @endif
                                        @if ($task->completed_at) · selesai {{ $task->completed_at->translatedFormat('d M Y') }} @endif
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section>
                <div class="flex items-center gap-2 border-b border-line-soft pb-2">
                    <x-icon name="timer" class="h-3.5 w-3.5 shrink-0 text-faint" />
                    <h3 class="text-[13.5px] font-semibold text-ink">Sedang dikerjakan</h3>
                    <span class="ml-auto text-xs font-semibold text-faint">{{ $report['in_progress']->count() }} tugas</span>
                </div>
                @if ($report['in_progress']->isEmpty())
                    <p class="mt-3 text-xs italic text-faint">Tidak ada tugas yang sedang dikerjakan atau ditinjau.</p>
                @else
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($report['in_progress'] as $task)
                            <li>
                                <div class="min-w-0 flex-1">
                                    <p class="flex flex-wrap items-center gap-2 text-[13px] font-medium text-ink">
                                        {{ $task->title }}
                                        @if ($task->status === \App\Models\Task::STATUS_DITINJAU)
                                            <x-status-badge type="task" :status="$task->status" />
                                        @endif
                                    </p>
                                    <p class="text-xs text-faint">
                                        {{ $task->phase_label }}
                                        @if ($task->assignee) · {{ $task->assignee->name }} @endif
                                        @if ($task->due_date) · target {{ $task->due_date->translatedFormat('d M Y') }} @endif
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section>
                <div class="flex items-center gap-2 border-b border-line-soft pb-2">
                    <x-icon name="alert-triangle" class="h-3.5 w-3.5 shrink-0 text-[#AE2E24]" />
                    <h3 class="text-[13.5px] font-semibold text-ink">Terhambat</h3>
                    <span class="ml-auto text-xs font-semibold text-faint">{{ $report['blocked']->count() }} tugas</span>
                </div>
                @if ($report['blocked']->isEmpty())
                    <p class="mt-3 text-xs italic text-faint">Tidak ada tugas yang terhambat. Bagus.</p>
                @else
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($report['blocked'] as $task)
                            <li>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[13px] font-medium text-ink">{{ $task->title }}</p>
                                    <p class="text-xs text-faint">
                                        {{ $task->phase_label }}
                                        @if ($task->assignee) · {{ $task->assignee->name }} @endif
                                        @if ($task->due_date) · target {{ $task->due_date->translatedFormat('d M Y') }} @endif
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section>
                <div class="flex items-center gap-2 border-b border-line-soft pb-2">
                    <x-icon name="flag" class="h-3.5 w-3.5 shrink-0 text-faint" />
                    <h3 class="text-[13.5px] font-semibold text-ink">Rencana minggu depan</h3>
                    <span class="ml-auto text-xs font-semibold text-faint">{{ $weekStart->copy()->addWeek()->translatedFormat('d M') }} – {{ $weekEnd->copy()->addWeek()->translatedFormat('d M') }}</span>
                </div>
                @if ($report['plan']->isEmpty())
                    <p class="mt-3 text-xs italic text-faint">Belum ada tugas terbuka untuk direncanakan.</p>
                @else
                    @if ($report['plan_is_fallback'])
                        <p class="mt-2 flex items-start gap-1.5 text-xs leading-4 text-muted">
                            <x-icon name="alert-circle" class="mt-px h-3 w-3 shrink-0 text-warning" />
                            Belum ada tugas dengan deadline minggu depan, jadi daftar ini menampilkan tugas terbuka terdekat.
                        </p>
                    @endif
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($report['plan'] as $task)
                            <li>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[13px] font-medium text-ink">{{ $task->title }}</p>
                                    <p class="text-xs text-faint">
                                        {{ $task->phase_label }}
                                        @if ($task->assignee) · {{ $task->assignee->name }} @endif
                                        @if ($task->due_date) · target {{ $task->due_date->translatedFormat('d M Y') }} @else · belum ada tanggal @endif
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <div class="flex flex-col gap-1 border-t border-line bg-[#FAFBFC] px-6 py-4 text-xs text-faint sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p>Laporan ini dihasilkan otomatis dari pembaruan tugas pada Gercep Studio.</p>
            <p class="font-mono">{{ $project->name }} · {{ $weekStart->format('Y-m-d') }}</p>
        </div>
    </article>
</div>
@endsection
