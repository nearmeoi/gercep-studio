@extends('layouts.public')

@section('title', $project['name'].' · Progres Proyek')

@php
    $progress = max(0, min(100, (int) $project['progress_percent']));
    $circumference = 2 * M_PI * 54;
    $offset = $circumference * (1 - $progress / 100);
    $totalTasks = $project['phases']->sum(fn ($phase) => $phase['tasks']->count());
    $doneTasks = $project['phases']->sum(fn ($phase) => $phase['tasks']->where('status', 'Done')->count());
    $taskTone = [
        'Done' => 'badge-green',
        'Berjalan' => 'badge-blue',
        'Terhambat' => 'badge-red',
        'Belum' => 'badge-gray',
    ];
    $report = $project['report'];
@endphp

@section('content')
<div class="space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-navy-900 p-6 text-white shadow-[0_16px_40px_rgba(11,27,58,0.25)] sm:p-8">
        <div class="pointer-events-none absolute inset-0 bg-dots opacity-60"></div>
        <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-brand-500/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-[#1D7F8C]/20 blur-3xl"></div>

        <div class="relative grid gap-8 lg:grid-cols-[1fr_auto] lg:items-center">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-2.5 py-1 text-[10px] font-semibold text-white/70">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#57D9A3]"></span>
                        Progres proyek
                    </span>
                    <span class="text-[10px] text-white/35">Diperbarui {{ $project['updated_at']->translatedFormat('d M Y, H:i') }} WIB</span>
                </div>
                <h1 class="mt-4 text-balance text-[30px] font-semibold leading-[1.15] tracking-[-0.03em] text-white sm:text-[36px]">{{ $project['name'] }}</h1>
                @if ($project['description'])
                    <p class="mt-3 max-w-2xl text-[13px] leading-6 text-white/60">{{ $project['description'] }}</p>
                @endif
                <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-[11px] text-white/50">
                    <span class="flex items-center gap-1.5">
                        <x-icon name="calendar" class="h-3.5 w-3.5" />
                        Mulai {{ $project['start_date']?->translatedFormat('d M Y') ?? '—' }}
                    </span>
                    <span class="flex items-center gap-1.5">
                        <x-icon name="flag" class="h-3.5 w-3.5" />
                        Target {{ $project['deadline']?->translatedFormat('d M Y') ?? '—' }}
                    </span>
                    <span class="flex items-center gap-1.5">
                        <x-icon name="list-checks" class="h-3.5 w-3.5" />
                        {{ $doneTasks }}/{{ $totalTasks }} tugas selesai
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-5 lg:pl-6">
                <div class="relative h-32 w-32 shrink-0 sm:h-36 sm:w-36">
                    <svg viewBox="0 0 128 128" class="h-32 w-32 -rotate-90 sm:h-36 sm:w-36">
                        <circle cx="64" cy="64" r="54" fill="none" stroke="rgba(255,255,255,0.12)" stroke-width="9" />
                        <circle
                            cx="64"
                            cy="64"
                            r="54"
                            fill="none"
                            stroke="#579DFF"
                            stroke-width="9"
                            stroke-linecap="round"
                            stroke-dasharray="{{ round($circumference, 2) }}"
                            stroke-dashoffset="{{ round($offset, 2) }}"
                        />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-[30px] font-semibold leading-none tracking-[-0.03em] tabular-nums text-white">{{ $progress }}%</span>
                        <span class="mt-1 text-[9px] font-bold uppercase tracking-[0.12em] text-white/40">Selesai</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="public-card p-5 sm:p-6">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-info-soft text-brand-600"><x-icon name="target" class="h-4 w-4" /></span>
                    <h2 class="text-[14px] font-semibold text-ink">Tujuan proyek</h2>
                </div>
                <p class="prose-lite mt-3">{{ $project['goal'] ?: 'Tujuan proyek belum diisi.' }}</p>
            </section>

            <section class="public-card p-5 sm:p-6">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-purple-soft text-[#5E4DB2]"><x-icon name="layers" class="h-4 w-4" /></span>
                    <h2 class="text-[14px] font-semibold text-ink">Ruang lingkup</h2>
                </div>
                <p class="prose-lite mt-3">{{ $project['in_scope'] ?: 'Rincian ruang lingkup belum diisi.' }}</p>
            </section>

            <section class="public-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line-soft px-5 py-4 sm:px-6">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-success-soft text-[#216E4E]"><x-icon name="clipboard" class="h-4 w-4" /></span>
                        <div>
                            <h2 class="text-[14px] font-semibold text-ink">Daftar pekerjaan</h2>
                            <p class="text-[10.5px] text-muted">Dikelompokkan berdasarkan fase proyek.</p>
                        </div>
                    </div>
                    <span class="badge badge-gray">{{ $totalTasks }} tugas</span>
                </div>

                @if ($project['phases']->isEmpty())
                    <div class="px-6 py-10 text-center text-[12px] text-faint">Belum ada tugas yang ditambahkan.</div>
                @else
                    <div class="divide-y divide-line-soft">
                        @foreach ($project['phases'] as $phase)
                            <div class="px-5 py-4 sm:px-6">
                                <div class="mb-2.5 flex items-center gap-2">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted">{{ $phase['label'] }}</p>
                                    <span class="rounded-full bg-[#F1F2F4] px-1.5 text-[9.5px] font-semibold text-muted">{{ $phase['tasks']->count() }}</span>
                                    <span class="h-px flex-1 bg-line-soft"></span>
                                </div>
                                <ul class="space-y-1.5">
                                    @foreach ($phase['tasks'] as $task)
                                        <li class="flex items-center gap-3 rounded-lg px-2 py-1.5 transition hover:bg-[#FAFBFC]">
                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $task['status'] === 'Done' ? 'bg-success' : ($task['status'] === 'Terhambat' ? 'bg-danger' : ($task['status'] === 'Berjalan' ? 'bg-brand-400' : 'bg-[#C1C7D0]')) }}"></span>
                                            <p class="min-w-0 flex-1 text-[12px] font-medium leading-5 {{ $task['status'] === 'Done' ? 'text-faint line-through' : 'text-ink' }}">{{ $task['title'] }}</p>
                                            <span class="hidden items-center gap-1.5 text-[10px] text-faint sm:flex">
                                                <x-icon name="user" class="h-3 w-3" />
                                                {{ $task['pic'] ?: 'Belum ada PIC' }}
                                            </span>
                                            <span class="badge {{ $taskTone[$task['status']] ?? 'badge-gray' }} shrink-0">
                                                <span class="badge-dot"></span>{{ $task['status'] }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="public-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line-soft px-5 py-4 sm:px-6">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-info-soft text-brand-600"><x-icon name="file-text" class="h-4 w-4" /></span>
                        <div>
                            <h2 class="text-[14px] font-semibold text-ink">Laporan mingguan</h2>
                            <p class="text-[10.5px] text-muted">{{ $report['week_start']->translatedFormat('d M') }} – {{ $report['week_end']->translatedFormat('d M Y') }} · dibuat otomatis</p>
                        </div>
                    </div>
                    <span class="badge badge-gray">Otomatis</span>
                </div>

                <div class="grid gap-0 sm:grid-cols-2">
                    <div class="border-b border-line-soft px-5 py-4 sm:border-r sm:px-6">
                        <p class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.08em] text-[#216E4E]"><x-icon name="check-circle" class="h-3 w-3" />Selesai minggu ini</p>
                        @if ($report['done']->isEmpty())
                            <p class="mt-2 text-[11px] italic text-faint">Belum ada tugas selesai.</p>
                        @else
                            <ul class="mt-2 space-y-1.5">
                                @foreach ($report['done'] as $title)
                                    <li class="flex items-start gap-2 text-[11.5px] leading-5 text-subtle"><span class="mt-2 h-1 w-1 shrink-0 rounded-full bg-success"></span>{{ $title }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="border-b border-line-soft px-5 py-4 sm:px-6">
                        <p class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.08em] text-brand-600"><x-icon name="timer" class="h-3 w-3" />Sedang berjalan</p>
                        @if ($report['in_progress']->isEmpty())
                            <p class="mt-2 text-[11px] italic text-faint">Tidak ada tugas berjalan.</p>
                        @else
                            <ul class="mt-2 space-y-1.5">
                                @foreach ($report['in_progress'] as $title)
                                    <li class="flex items-start gap-2 text-[11.5px] leading-5 text-subtle"><span class="mt-2 h-1 w-1 shrink-0 rounded-full bg-brand-400"></span>{{ $title }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="border-b border-line-soft px-5 py-4 sm:border-b-0 sm:border-r sm:px-6">
                        <p class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.08em] text-[#AE2E24]"><x-icon name="alert-triangle" class="h-3 w-3" />Terhambat</p>
                        @if ($report['blocked']->isEmpty())
                            <p class="mt-2 text-[11px] italic text-faint">Tidak ada hambatan.</p>
                        @else
                            <ul class="mt-2 space-y-1.5">
                                @foreach ($report['blocked'] as $title)
                                    <li class="flex items-start gap-2 text-[11.5px] leading-5 text-subtle"><span class="mt-2 h-1 w-1 shrink-0 rounded-full bg-danger"></span>{{ $title }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="px-5 py-4 sm:px-6">
                        <p class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.08em] text-[#5E4DB2]"><x-icon name="flag" class="h-3 w-3" />Rencana minggu depan</p>
                        @if ($report['plan']->isEmpty())
                            <p class="mt-2 text-[11px] italic text-faint">Belum ada rencana.</p>
                        @else
                            <ul class="mt-2 space-y-1.5">
                                @foreach ($report['plan'] as $title)
                                    <li class="flex items-start gap-2 text-[11.5px] leading-5 text-subtle"><span class="mt-2 h-1 w-1 shrink-0 rounded-full bg-purple"></span>{{ $title }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-5">
            <section class="public-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-warning-soft text-[#7F5F01]"><x-icon name="flag" class="h-4 w-4" /></span>
                        <h2 class="text-[14px] font-semibold text-ink">Timeline</h2>
                    </div>
                </div>
                <div class="px-5 py-4">
                    <div class="relative">
                        <div class="absolute bottom-2 left-[7px] top-2 w-px bg-line"></div>
                        <ul class="space-y-5">
                            <li class="relative flex items-start gap-3">
                                <span class="relative z-10 mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2 border-brand-500 bg-white">
                                    <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                                </span>
                                <div>
                                    <p class="text-[9.5px] font-bold uppercase tracking-[0.08em] text-faint">Mulai</p>
                                    <p class="mt-0.5 text-[12px] font-semibold text-ink">{{ $project['start_date']?->translatedFormat('d F Y') ?? 'Belum ditentukan' }}</p>
                                </div>
                            </li>
                            <li class="relative flex items-start gap-3">
                                <span class="relative z-10 mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2 {{ $project['deadline'] ? 'border-[#E2B203]' : 'border-line' }} bg-white">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $project['deadline'] ? 'bg-[#E2B203]' : 'bg-line' }}"></span>
                                </span>
                                <div>
                                    <p class="text-[9.5px] font-bold uppercase tracking-[0.08em] text-faint">Target selesai</p>
                                    <p class="mt-0.5 text-[12px] font-semibold text-ink">{{ $project['deadline']?->translatedFormat('d F Y') ?? 'Belum ditentukan' }}</p>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-4 rounded-lg bg-[#FAFBFC] p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-medium text-faint">Progres saat ini</span>
                            <span class="text-[12px] font-bold tabular-nums text-ink">{{ $progress }}%</span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#EBECF0]">
                            <div class="h-full rounded-full bg-brand-500 transition-all duration-500" style="width: {{ $progress }}%"></div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="public-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-info-soft text-brand-600"><x-icon name="flag" class="h-4 w-4" /></span>
                        <h2 class="text-[14px] font-semibold text-ink">Milestone</h2>
                    </div>
                    <span class="badge badge-gray">{{ $project['milestones']->where('is_completed', true)->count() }}/{{ $project['milestones']->count() }}</span>
                </div>
                <div class="px-5 py-4">
                    @if ($project['milestones']->isEmpty())
                        <p class="text-[11.5px] italic text-faint">Belum ada milestone.</p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($project['milestones'] as $milestone)
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full {{ $milestone['is_completed'] ? 'bg-success text-white' : 'border border-[#C1C7D0] bg-white text-transparent' }}">
                                        <x-icon name="check" class="h-2.5 w-2.5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[11.5px] font-medium leading-5 {{ $milestone['is_completed'] ? 'text-faint line-through' : 'text-ink' }}">{{ $milestone['title'] }}</p>
                                        <p class="text-[9.5px] text-faint">{{ $milestone['due_date']?->translatedFormat('d M Y') ?? 'Tanpa tanggal' }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            <section class="public-card p-5">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#F1F2F4] text-subtle"><x-icon name="refresh" class="h-4 w-4" /></span>
                    <h2 class="text-[14px] font-semibold text-ink">Pembaruan terakhir</h2>
                </div>
                <p class="mt-2.5 text-[12px] font-semibold text-ink">{{ $project['updated_at']->translatedFormat('d F Y') }}</p>
                <p class="text-[10.5px] text-muted">pukul {{ $project['updated_at']->translatedFormat('H:i') }} WIB</p>
                <p class="mt-3 flex items-start gap-1.5 border-t border-line-soft pt-3 text-[10px] leading-4 text-faint">
                    <x-icon name="eye" class="mt-px h-3 w-3 shrink-0" />
                    Halaman ini hanya menampilkan informasi proyek yang dipublikasikan dan tidak dapat diubah oleh pengunjung.
                </p>
            </section>
        </div>
    </div>
</div>
@endsection
