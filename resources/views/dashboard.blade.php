@extends('layouts.app')

@section('title', 'Beranda')
@section('section', 'Beranda')

@php
    $firstName = explode(' ', auth()->user()->name)[0];
    $summary = match (true) {
        $myWeekCount > 0 && $attention['total'] > 0 => $myWeekCount.' tugas menunggu minggu ini, dan '.$attention['total'].' hal perlu perhatian.',
        $myWeekCount > 0 => $myWeekCount.' tugas menunggu minggu ini. Satu per satu, pasti beres.',
        $attention['total'] > 0 => $attention['total'].' hal perlu perhatian hari ini.',
        default => 'Tidak ada yang mendesak. Hari yang pas untuk mencicil pekerjaan berikutnya.',
    };
    $pipeline = [
        ['status' => 'baru', 'label' => 'Lead baru', 'hint' => 'Menunggu dihubungi', 'icon' => 'inbox', 'tone' => 'badge-blue'],
        ['status' => 'dihubungi', 'label' => 'Dihubungi', 'hint' => 'Sudah ada obrolan', 'icon' => 'message', 'tone' => 'badge-teal'],
        ['status' => 'negosiasi', 'label' => 'Negosiasi', 'hint' => 'Sedang dibahas', 'icon' => 'target', 'tone' => 'badge-amber'],
        ['status' => 'deal', 'label' => 'Deal', 'hint' => 'Sudah sepakat', 'icon' => 'check-circle', 'tone' => 'badge-green'],
    ];
@endphp

@section('content')
<div class="space-y-5">
    <section class="app-hero relative overflow-hidden rounded-2xl px-6 py-6 text-white sm:px-8">
        <div class="hero-glow-a pointer-events-none absolute -right-12 -top-16 h-64 w-64 rounded-full blur-3xl"></div>
        <div class="hero-glow-b pointer-events-none absolute -bottom-24 left-1/3 h-52 w-52 rounded-full blur-3xl"></div>
        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="hero-eyebrow text-xs font-semibold">{{ today()->translatedFormat('l, d F Y') }}</p>
            <h1 class="mt-1.5 text-[26px] font-bold tracking-[-0.03em] text-white sm:text-[28px]">{{ $greeting }}, {{ $firstName }}!</h1>
            <p class="hero-sub mt-2 text-[13.5px] leading-6">{{ $summary }}</p>
        </div>
        <div class="shrink-0 lg:text-right">
            <x-attendance-actions :current="$attendance" class="lg:justify-end" />
            @if ($attendance)
                <p class="hero-sub text-xs {{ $attendance->isOpen() ? 'mt-2' : '' }}">
                    {{ $attendance->isOpen() ? \App\Models\Attendance::PLACES[$attendance->place].' sejak '.$attendance->checked_in_at->format('H.i') : 'Kerja hari ini '.$attendance->duration_label.'. Selamat beristirahat!' }}
                </p>
            @endif
        </div>
        </div>
    </section>

    <div class="grid items-start gap-4 xl:grid-cols-12">
        <section class="card xl:col-span-7" data-tour="my-work">
            <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                <div>
                    <h2 class="card-title">Pekerjaan saya</h2>
                    <p class="mt-0.5 text-xs text-muted">Diurutkan dari tenggat terdekat.</p>
                </div>
                <span class="badge">{{ $myTaskCount }} tugas</span>
            </div>
            @if ($myTasks->isEmpty())
                <x-empty-state icon="check-square" title="Belum ada tugas untuk Anda" description="Tugas yang ditugaskan kepada Anda akan muncul di sini.">
                    <a href="{{ route('projects.index') }}" class="btn-secondary btn-sm">Lihat proyek</a>
                </x-empty-state>
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($myTasks as $task)
                        <a href="{{ route('tasks.edit', $task) }}" class="group flex items-center gap-3 px-5 py-3 transition hover:bg-surface-muted">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-semibold text-ink group-hover:text-brand-600">{{ $task->title }}</p>
                                <p class="mt-0.5 truncate text-xs text-muted">{{ $task->project?->name }}</p>
                            </div>
                            <x-status-badge type="task" :status="$task->status" />
                            <span class="w-16 shrink-0 text-right text-xs {{ $task->isOverdue() ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">
                                {{ $task->due_date ? ($task->due_date->isToday() ? 'Hari ini' : $task->due_date->translatedFormat('d M')) : '—' }}
                            </span>
                        </a>
                    @endforeach
                </div>
                @if ($myTaskCount > $myTasks->count())
                    <p class="border-t border-line-soft px-5 py-3 text-center text-xs text-muted">
                        {{ $myTaskCount - $myTasks->count() }} tugas lain ada di
                        <a href="{{ route('projects.kanban.all') }}" class="font-semibold text-brand-600 hover:text-brand-700">papan tugas</a>.
                    </p>
                @endif
            @endif
        </section>

        <section class="card scroll-mt-20 xl:col-span-5" id="perhatian">
            <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                <div>
                    <h2 class="card-title">Perlu perhatian</h2>
                    <p class="mt-0.5 text-xs text-muted">Hal yang menunggu tindakan Anda.</p>
                </div>
                @if ($attention['total'] > 0)
                    <span class="badge badge-red">{{ $attention['total'] }}</span>
                @endif
            </div>
            @if ($attention['total'] === 0)
                <x-empty-state icon="check-circle" title="Semua beres!" description="Tidak ada yang menunggu tindakan Anda." />
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($attention['tasks'] as $task)
                        <a href="{{ $task['url'] }}" class="flex items-center gap-3 px-5 py-3 transition hover:bg-surface-muted">
                            <span class="badge {{ $task['tone'] }} h-8 w-8 shrink-0 justify-center px-0"><x-icon :name="$task['icon']" class="h-4 w-4" /></span>
                            <p class="min-w-0 flex-1 text-[13px] font-semibold text-ink">{{ $task['label'] }}</p>
                            <span class="text-[13px] font-bold tabular-nums text-subtle">{{ $task['count'] }}</span>
                            <x-icon name="chevron-right" class="h-3.5 w-3.5 shrink-0 text-faint" />
                        </a>
                    @endforeach
                    @foreach ($attention['revisions'] as $revision)
                        <a href="{{ route('projects.show', $revision->project_id) }}#revisi" class="flex items-center gap-3 px-5 py-3 transition hover:bg-surface-muted">
                            <span class="badge badge-amber h-8 w-8 shrink-0 justify-center px-0"><x-icon name="message" class="h-4 w-4" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-semibold text-ink">{{ $revision->title }}</p>
                                <p class="truncate text-xs text-muted">Revisi klien · {{ $revision->project?->name }}</p>
                            </div>
                            <x-icon name="chevron-right" class="h-3.5 w-3.5 shrink-0 text-faint" />
                        </a>
                    @endforeach
                    @foreach ($attention['overdue'] as $client)
                        <a href="{{ route('clients.show', $client) }}" class="flex items-center gap-3 px-5 py-3 transition hover:bg-surface-muted">
                            <span class="badge badge-red h-8 w-8 shrink-0 justify-center px-0"><x-icon name="clock" class="h-4 w-4" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-semibold text-ink">{{ $client->name }}</p>
                                <p class="truncate text-xs text-muted">Follow-up terlambat {{ (int) $client->next_follow_up_date->diffInDays(today()) }} hari</p>
                            </div>
                            <x-icon name="chevron-right" class="h-3.5 w-3.5 shrink-0 text-faint" />
                        </a>
                    @endforeach
                </div>
                @if ($attention['overdue_count'] > $attention['overdue']->count())
                    <div class="border-t border-line-soft px-5 py-3 text-center">
                        <a href="{{ route('clients.index', ['overdue' => 1]) }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Lihat semua {{ $attention['overdue_count'] }} follow-up terlambat</a>
                    </div>
                @endif
            @endif
        </section>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($pipeline as $stage)
            <a href="{{ route('clients.index', ['status' => $stage['status']]) }}" class="card-interactive flex items-center gap-3 p-4">
                <span class="badge {{ $stage['tone'] }} hidden h-10 w-10 shrink-0 justify-center rounded-xl px-0 sm:inline-flex">
                    <x-icon :name="$stage['icon']" class="h-5 w-5" />
                </span>
                <span class="min-w-0">
                    <span class="block text-xs font-semibold text-muted">{{ $stage['label'] }}</span>
                    <span class="mt-1 block text-[24px] font-bold leading-none tracking-[-0.02em] tabular-nums text-ink">{{ $counts[$stage['status']] }}</span>
                    <span class="mt-1.5 block truncate text-xs text-muted">{{ $stage['hint'] }}</span>
                </span>
            </a>
        @endforeach
    </div>

    <div class="grid items-start gap-4 xl:grid-cols-12">
        <section class="card xl:col-span-7">
            <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                <h2 class="card-title">Proyek berjalan</h2>
                <a href="{{ route('projects.index', ['status' => 'berjalan']) }}" class="btn-ghost btn-sm">
                    Lihat semua
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </div>
            @if ($activeProjects->isEmpty())
                <x-empty-state icon="folder" title="Belum ada proyek berjalan" description="Ubah status klien menjadi Deal lalu buat proyek pertama.">
                    <a href="{{ route('projects.create') }}" class="btn-secondary btn-sm">Buat proyek</a>
                </x-empty-state>
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($activeProjects as $project)
                        <a href="{{ route('projects.show', $project) }}" class="group block px-5 py-3.5 transition hover:bg-surface-muted">
                            <div class="flex items-baseline justify-between gap-3">
                                <p class="truncate text-[13px] font-semibold text-ink group-hover:text-brand-600">{{ $project->name }}</p>
                                <p class="shrink-0 text-xs {{ $project->isOverdue() ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">{{ $project->deadline?->translatedFormat('d M Y') ?? 'Tanpa deadline' }}</p>
                            </div>
                            <div class="mt-2 flex items-center gap-3">
                                <x-progress-bar :value="$project->progress_percent" class="flex-1" />
                                <span class="shrink-0 text-xs font-semibold tabular-nums text-subtle">{{ $project->progress_percent }}% · {{ $project->done_tasks_count }}/{{ $project->tasks_count }} tugas</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="space-y-4 xl:col-span-5">
            <section class="card">
                <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Follow-up hari ini</h2>
                    <span class="badge">{{ $todayFollowUps->count() }}</span>
                </div>
                @forelse ($todayFollowUps as $client)
                    <a href="{{ route('clients.show', $client) }}" class="flex items-center gap-3 border-b border-line-soft px-5 py-3 transition last:border-b-0 hover:bg-surface-muted">
                        <x-avatar :user="null" :name="$client->name" size="h-8 w-8" text="text-[10px]" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[13px] font-semibold text-ink">{{ $client->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $client->company ?: 'Tanpa perusahaan' }}</p>
                        </div>
                        <x-status-badge type="client" :status="$client->status" />
                    </a>
                @empty
                    <p class="px-5 py-5 text-[13px] text-muted">Tidak ada jadwal follow-up hari ini.</p>
                @endforelse
            </section>

            <section class="card">
                <h2 class="card-title px-5 pt-4">Tugas tim minggu ini</h2>
                <dl class="grid grid-cols-3 divide-x divide-line-soft py-4 text-center">
                    <div class="px-2">
                        <dd class="text-[22px] font-bold leading-none tabular-nums text-[var(--success-text)]">{{ $weeklyDone }}</dd>
                        <dt class="mt-1.5 text-xs text-muted">Selesai</dt>
                    </div>
                    <div class="px-2">
                        <dd class="text-[22px] font-bold leading-none tabular-nums text-ink">{{ $openTasks }}</dd>
                        <dt class="mt-1.5 text-xs text-muted">Belum selesai</dt>
                    </div>
                    <div class="px-2">
                        <dd class="text-[22px] font-bold leading-none tabular-nums {{ $blockedTasks > 0 ? 'text-[var(--danger-text)]' : 'text-ink' }}">{{ $blockedTasks }}</dd>
                        <dt class="mt-1.5 text-xs text-muted">Terhambat</dt>
                    </div>
                </dl>
            </section>
        </div>
    </div>
</div>
@endsection
