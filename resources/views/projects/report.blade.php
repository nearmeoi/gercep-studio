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
    <div class="no-print">
        <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
            <a href="{{ route('projects.index') }}" class="hover:text-subtle">Proyek</a>
            <span>/</span>
            <a href="{{ route('projects.show', $project) }}" class="max-w-[200px] truncate hover:text-subtle">{{ $project->name }}</a>
            <span>/</span>
            <span>Laporan mingguan</span>
        </div>
        <div class="mt-2 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="text-[26px] font-semibold tracking-[-0.03em] text-ink">Laporan mingguan</h1>
                <p class="mt-1 text-[13px] text-muted">{{ $project->name }} · {{ $weekStart->translatedFormat('d M') }} – {{ $weekEnd->translatedFormat('d M Y') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('projects.report', ['project' => $project, 'week' => $prevWeek]) }}" class="btn-secondary btn-sm">
                    <x-icon name="chevron-left" class="h-3.5 w-3.5" />
                    Sebelumnya
                </a>
                @unless ($isCurrentWeek)
                    <a href="{{ route('projects.report', $project) }}" class="btn-ghost btn-sm">Minggu ini</a>
                @endunless
                <a href="{{ route('projects.report', ['project' => $project, 'week' => $nextWeek]) }}" class="btn-secondary btn-sm">
                    Berikutnya
                    <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
                <button type="button" class="btn-primary btn-sm" onclick="window.print()">
                    <x-icon name="file-text" class="h-3.5 w-3.5" />
                    Cetak / PDF
                </button>
            </div>
        </div>
    </div>

    <article class="card overflow-hidden">
        <div class="border-b border-line bg-gradient-to-br from-[#F7FAFF] via-white to-white px-6 py-6 sm:px-8">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <x-brand-mark class="h-7 w-7" />
                        <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-brand-600">Gercep Studio · Laporan Mingguan</p>
                    </div>
                    <h2 class="mt-4 text-[24px] font-semibold tracking-[-0.025em] text-ink">{{ $project->name }}</h2>
                    <p class="mt-1 text-[12px] text-muted">
                        Periode {{ $weekStart->translatedFormat('d F Y') }} – {{ $weekEnd->translatedFormat('d F Y') }}
                    </p>
                    <p class="mt-1 text-[10.5px] text-faint">Dibuat otomatis pada {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
                </div>
                <div class="flex items-center gap-5 rounded-xl border border-line bg-white p-4">
                    <div>
                        <p class="text-[9.5px] font-bold uppercase tracking-[0.08em] text-faint">Progres total</p>
                        <p class="mt-1 text-[24px] font-semibold leading-none tabular-nums text-ink">{{ $project->progress_percent }}%</p>
                    </div>
                    <div class="h-10 w-px bg-line"></div>
                    <div>
                        <p class="text-[9.5px] font-bold uppercase tracking-[0.08em] text-faint">Status</p>
                        <div class="mt-1.5"><x-status-badge type="project" :status="$project->status" /></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 border-b border-line px-6 py-4 sm:grid-cols-4 sm:px-8">
            <div>
                <p class="text-[9.5px] font-bold uppercase tracking-[0.08em] text-faint">Selesai minggu ini</p>
                <p class="mt-1 text-[20px] font-semibold leading-none tabular-nums text-[#216E4E]">{{ $report['done']->count() }}</p>
            </div>
            <div>
                <p class="text-[9.5px] font-bold uppercase tracking-[0.08em] text-faint">Sedang berjalan</p>
                <p class="mt-1 text-[20px] font-semibold leading-none tabular-nums text-brand-600">{{ $report['in_progress']->count() }}</p>
            </div>
            <div>
                <p class="text-[9.5px] font-bold uppercase tracking-[0.08em] text-faint">Terhambat</p>
                <p class="mt-1 text-[20px] font-semibold leading-none tabular-nums text-[#AE2E24]">{{ $report['blocked']->count() }}</p>
            </div>
            <div>
                <p class="text-[9.5px] font-bold uppercase tracking-[0.08em] text-faint">Rencana minggu depan</p>
                <p class="mt-1 text-[20px] font-semibold leading-none tabular-nums text-ink">{{ $report['plan']->count() }}</p>
            </div>
        </div>

        <div class="space-y-7 px-6 py-6 sm:px-8">
            <section>
                <div class="flex items-center gap-2 border-b border-line-soft pb-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-success-soft text-[#216E4E]"><x-icon name="check" class="h-3.5 w-3.5" /></span>
                    <h3 class="text-[13px] font-semibold text-ink">Selesai minggu ini</h3>
                    <span class="ml-auto text-[10.5px] font-semibold text-faint">{{ $report['done']->count() }} tugas</span>
                </div>
                @if ($report['done']->isEmpty())
                    <p class="mt-3 text-[11.5px] italic text-faint">Tidak ada tugas yang diselesaikan pada periode ini.</p>
                @else
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($report['done'] as $task)
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-success"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12px] font-medium text-ink">{{ $task->title }}</p>
                                    <p class="text-[10px] text-faint">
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
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-info-soft text-brand-600"><x-icon name="timer" class="h-3.5 w-3.5" /></span>
                    <h3 class="text-[13px] font-semibold text-ink">Sedang dikerjakan</h3>
                    <span class="ml-auto text-[10.5px] font-semibold text-faint">{{ $report['in_progress']->count() }} tugas</span>
                </div>
                @if ($report['in_progress']->isEmpty())
                    <p class="mt-3 text-[11.5px] italic text-faint">Tidak ada tugas berstatus Berjalan saat ini.</p>
                @else
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($report['in_progress'] as $task)
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-400"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12px] font-medium text-ink">{{ $task->title }}</p>
                                    <p class="text-[10px] text-faint">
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
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-danger-soft text-[#AE2E24]"><x-icon name="alert-triangle" class="h-3.5 w-3.5" /></span>
                    <h3 class="text-[13px] font-semibold text-ink">Terhambat</h3>
                    <span class="ml-auto text-[10.5px] font-semibold text-faint">{{ $report['blocked']->count() }} tugas</span>
                </div>
                @if ($report['blocked']->isEmpty())
                    <p class="mt-3 text-[11.5px] italic text-faint">Tidak ada tugas yang terhambat. Bagus.</p>
                @else
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($report['blocked'] as $task)
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-danger"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12px] font-medium text-ink">{{ $task->title }}</p>
                                    <p class="text-[10px] text-faint">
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
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-purple-soft text-[#5E4DB2]"><x-icon name="flag" class="h-3.5 w-3.5" /></span>
                    <h3 class="text-[13px] font-semibold text-ink">Rencana minggu depan</h3>
                    <span class="ml-auto text-[10.5px] font-semibold text-faint">{{ $weekStart->copy()->addWeek()->translatedFormat('d M') }} – {{ $weekEnd->copy()->addWeek()->translatedFormat('d M') }}</span>
                </div>
                @if ($report['plan']->isEmpty())
                    <p class="mt-3 text-[11.5px] italic text-faint">Belum ada tugas terbuka untuk direncanakan.</p>
                @else
                    @if ($report['plan_is_fallback'])
                        <p class="mt-2 flex items-start gap-1.5 text-[10px] leading-4 text-muted">
                            <x-icon name="alert-circle" class="mt-px h-3 w-3 shrink-0 text-warning" />
                            Belum ada tugas dengan deadline minggu depan, jadi daftar ini menampilkan tugas terbuka terdekat.
                        </p>
                    @endif
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($report['plan'] as $task)
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-purple"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12px] font-medium text-ink">{{ $task->title }}</p>
                                    <p class="text-[10px] text-faint">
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

        <div class="flex flex-col gap-1 border-t border-line bg-[#FAFBFC] px-6 py-4 text-[9.5px] text-faint sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p>Laporan ini dihasilkan otomatis dari pembaruan tugas pada Gercep Studio.</p>
            <p class="font-mono">{{ $project->name }} · {{ $weekStart->format('Y-m-d') }}</p>
        </div>
    </article>
</div>
@endsection
