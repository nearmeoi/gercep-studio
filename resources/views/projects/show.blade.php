@extends('layouts.app')

@section('title', $project->name)
@section('section', 'Proyek')

@php
    $circumference = 2 * M_PI * 52;
    $progressOffset = $circumference * (1 - min(100, max(0, $project->progress_percent)) / 100);
    $daysLeft = $project->deadline ? (int) round(today()->diffInDays($project->deadline, false)) : null;
    $doneMilestones = $project->milestones->where('is_completed', true)->count();
@endphp

@section('content')
<div class="space-y-5">
    <div>
        <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
            <a href="{{ route('projects.index') }}" class="hover:text-subtle">Proyek</a>
            <span>/</span>
            <span class="max-w-[240px] truncate">{{ $project->name }}</span>
        </div>

        <div class="mt-3 flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div class="flex items-start gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-surface-hover text-[15px] font-bold text-subtle">
                    {{ strtoupper(mb_substr($project->name, 0, 2)) }}
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-[24px] font-semibold tracking-[-0.03em] text-ink">{{ $project->name }}</h1>
                        <x-status-badge type="project" :status="$project->status" />
                        @if ($project->is_conversion)
                            <span class="badge badge-purple">Dari Deal</span>
                        @endif
                        @if ($project->isPublic())
                            <span class="badge badge-green"><x-icon name="globe" class="h-3 w-3" />Publik aktif</span>
                        @endif
                    </div>
                    <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[12px] text-muted">
                        <a href="{{ route('clients.show', $project->client) }}" class="flex items-center gap-1.5 font-medium text-subtle hover:text-brand-600">
                            <x-icon name="building" class="h-3.5 w-3.5 text-faint" />
                            {{ $project->client?->company ?: $project->client?->name ?? 'Tanpa klien' }}
                        </a>
                        <span class="text-faint">·</span>
                        <span class="flex items-center gap-1.5">
                            <x-icon name="calendar" class="h-3.5 w-3.5 text-faint" />
                            {{ $project->start_date?->translatedFormat('d M Y') ?? 'Tanpa tanggal mulai' }}
                            @if ($project->deadline)
                                <span class="text-faint">→</span>
                                {{ $project->deadline->translatedFormat('d M Y') }}
                            @endif
                        </span>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('projects.weekly', $project) }}" class="btn-secondary">
                    <x-icon name="calendar" class="h-4 w-4" />
                    Minggu ini
                </a>
                <a href="{{ route('projects.report', $project) }}" class="btn-secondary">
                    <x-icon name="file-text" class="h-4 w-4" />
                    Laporan
                </a>
                <a href="{{ route('projects.edit', $project) }}" class="btn-secondary">
                    <x-icon name="settings" class="h-4 w-4" />
                    Pengaturan
                </a>
                @if (auth()->user()->isAdmin())
                    <x-confirm-form
                        :action="route('projects.destroy', $project)"
                        title="Hapus proyek ini?"
                        :description="'Proyek '.$project->name.' beserta seluruh tugas dan milestone akan dihapus permanen. Tautan publik otomatis tidak berlaku.'"
                        label="Hapus"
                        class="btn-secondary text-[#AE2E24]"
                        icon="trash"
                    />
                @endif
            </div>
        </div>
    </div>

    <x-project-tabs :project="$project" />

    <div class="grid gap-4 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-8">
            <section class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div>
                        <h2 class="card-title">Progres per fase</h2>
                        <p class="mt-0.5 text-[11px] text-muted">Persentase dihitung dari tugas berstatus Done pada tiap fase.</p>
                    </div>
                    <span class="badge badge-gray">{{ $doneTasks }}/{{ $totalTasks }} tugas selesai</span>
                </div>
                <div class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ($phaseStats as $phase)
                        <div class="rounded-lg border border-line-soft bg-[#FAFBFC] p-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-[10.5px] font-semibold text-subtle" title="{{ $phase['label'] }}">{{ $phase['short'] }}</p>
                                <span class="text-[10px] font-semibold tabular-nums text-faint">{{ $phase['percent'] }}%</span>
                            </div>
                            <div class="mt-2">
                                <x-progress-bar :value="$phase['percent']" height="h-1" />
                            </div>
                            <p class="mt-1.5 text-[9.5px] text-faint">{{ $phase['done'] }}/{{ $phase['total'] }} tugas</p>
                        </div>
                    @endforeach
                </div>
            </section>

            <div class="space-y-4" data-tour="project-tasks">
                @foreach ($phaseStats as $phase)
                    <section class="card overflow-hidden" id="fase-{{ $phase['key'] }}" x-data="{ open: true }">
                        <div class="flex items-center gap-3 border-b border-line-soft px-5 py-3.5">
                            <button type="button" class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-faint hover:bg-[#F1F2F4] hover:text-ink" @click="open = !open" :aria-expanded="open" aria-label="Buka/tutup fase">
                                <x-icon name="chevron-down" class="h-4 w-4 transition" x-bind:class="open ? '' : '-rotate-90'" />
                            </button>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-[13.5px] font-semibold text-ink">{{ $phase['label'] }}</h2>
                                    <span class="badge badge-gray">{{ $phase['done'] }}/{{ $phase['total'] }}</span>
                                    @if ($phase['percent'] === 100 && $phase['total'] > 0)
                                        <span class="badge badge-green"><x-icon name="check" class="h-2.5 w-2.5" />Selesai</span>
                                    @endif
                                </div>
                                <div class="mt-1.5 flex max-w-xs items-center gap-2">
                                    <x-progress-bar :value="$phase['percent']" height="h-1" />
                                    <span class="w-7 text-right text-[9.5px] font-semibold tabular-nums text-faint">{{ $phase['percent'] }}%</span>
                                </div>
                            </div>
                            <a href="{{ route('projects.tasks.create', ['project' => $project, 'phase' => $phase['key']]) }}" class="btn-ghost btn-sm shrink-0">
                                <x-icon name="plus" class="h-3.5 w-3.5" />
                                <span class="hidden sm:inline">Tugas</span>
                            </a>
                        </div>

                        <div x-show="open" x-transition.opacity.duration.150ms>
                            @if ($phase['tasks']->isEmpty())
                                <div class="flex flex-col items-center justify-center px-5 py-8 text-center">
                                    <p class="text-[11.5px] text-faint">Belum ada tugas di fase ini.</p>
                                    <a href="{{ route('projects.tasks.create', ['project' => $project, 'phase' => $phase['key']]) }}" class="mt-2 text-[11px] font-semibold text-brand-600 hover:text-brand-700">Tambah tugas pertama</a>
                                </div>
                            @else
                                <div class="divide-y divide-line-soft">
                                    @foreach ($phase['tasks'] as $task)
                                        <div class="group flex items-start gap-3 px-4 py-3 transition hover:bg-[#FAFBFC] sm:px-5">
                                            <form method="POST" action="{{ route('tasks.status', $task) }}" class="mt-0.5 shrink-0">
                                                @csrf
                                                @method('PATCH')
                                                <select
                                                    name="status"
                                                    onchange="this.form.submit()"
                                                    aria-label="Status tugas {{ $task->title }}"
                                                    class="w-[92px] cursor-pointer rounded-md border-0 py-1 pl-2 pr-6 text-[10.5px] font-semibold shadow-sm focus:ring-2 focus:ring-brand-300
                                                        {{ $task->status === 'terhambat' ? 'bg-surface-hover text-[#AE2E24]' : 'bg-surface-hover text-subtle' }}"
                                                    style="background-position: right 0.3rem center; background-size: 12px;"
                                                >
                                                    @foreach (\App\Models\Task::STATUSES as $key => $label)
                                                        <option value="{{ $key }}" @selected($task->status === $key)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </form>

                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a href="{{ route('tasks.edit', $task) }}" class="text-[12.5px] font-medium leading-5 {{ $task->status === 'done' ? 'text-faint line-through' : 'text-ink' }} hover:text-brand-600">
                                                        {{ $task->title }}
                                                    </a>
                                                    @if ($task->isOverdue())
                                                        <span class="badge badge-red"><x-icon name="alert-circle" class="h-2.5 w-2.5" />Lewat deadline</span>
                                                    @endif
                                                </div>
                                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[10px] text-faint">
                                                    @if ($task->assignee)
                                                        <span class="flex items-center gap-1.5">
                                                            <x-avatar :user="$task->assignee" size="h-4 w-4" text="text-[7px]" />
                                                            {{ $task->assignee->name }}
                                                        </span>
                                                    @else
                                                        <span class="flex items-center gap-1 text-faint"><x-icon name="user" class="h-3 w-3" />Belum ada PIC</span>
                                                    @endif
                                                    @if ($task->due_date)
                                                        <span class="flex items-center gap-1 {{ $task->isOverdue() ? 'font-semibold text-[#AE2E24]' : '' }}">
                                                            <x-icon name="calendar" class="h-3 w-3" />
                                                            {{ $task->due_date->translatedFormat('d M') }}
                                                        </span>
                                                    @endif
                                                    @if ($task->status === 'done' && $task->completed_at)
                                                        <span class="flex items-center gap-1 text-subtle">
                                                            <x-icon name="check" class="h-3 w-3" />
                                                            Selesai {{ $task->completed_at->translatedFormat('d M') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="flex shrink-0 items-center gap-0.5 opacity-60 transition group-hover:opacity-100">
                                                <a href="{{ route('tasks.edit', $task) }}" class="icon-btn h-7 w-7" title="Edit tugas" aria-label="Edit tugas {{ $task->title }}">
                                                    <x-icon name="pencil" class="h-3.5 w-3.5" />
                                                </a>
                                                @if (auth()->user()->isAdmin())
                                                    <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Hapus tugas ini? Progres proyek akan dihitung ulang.')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="icon-btn h-7 w-7 text-faint hover:text-[#AE2E24]" title="Hapus tugas" aria-label="Hapus tugas {{ $task->title }}">
                                                            <x-icon name="trash" class="h-3.5 w-3.5" />
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="border-t border-line-soft bg-[#FAFBFC] px-4 py-2 sm:px-5">
                                    <a href="{{ route('projects.tasks.create', ['project' => $project, 'phase' => $phase['key']]) }}" class="flex items-center gap-1.5 text-[10.5px] font-semibold text-muted hover:text-brand-600">
                                        <x-icon name="plus" class="h-3 w-3" />
                                        Tambah tugas ke {{ $phase['label'] }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>

            <section class="card">
                <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                    <x-icon name="file-text" class="h-4 w-4 shrink-0 text-faint" />
                    <div>
                        <h2 class="card-title">Ringkasan proyek</h2>
                        <p class="text-[11px] text-muted">Tujuan dan ruang lingkup pekerjaan.</p>
                    </div>
                </div>
                <div class="space-y-4 px-5 py-5">
                    <div>
                        <p class="section-label">Deskripsi</p>
                        <p class="prose-lite mt-1.5">{{ $project->description ?: 'Belum ada deskripsi.' }}</p>
                    </div>
                    <div>
                        <p class="section-label">Tujuan</p>
                        <p class="prose-lite mt-1.5">{{ $project->goal ?: 'Belum ada tujuan yang dicatat.' }}</p>
                    </div>
                    <div>
                        <p class="section-label">Termasuk lingkup</p>
                        <p class="prose-lite mt-1.5">{{ $project->in_scope ?: 'Belum ada rincian lingkup.' }}</p>
                    </div>
                    @if ($project->out_of_scope)
                        <div class="rounded-lg border border-line-soft bg-[#FAFBFC] p-3.5">
                            <p class="flex items-center gap-1.5 section-label"><x-icon name="lock" class="h-3 w-3" />Di luar lingkup · internal</p>
                            <p class="prose-lite mt-1.5">{{ $project->out_of_scope }}</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="space-y-4 xl:col-span-4">
            <section class="card p-5">
                <div class="flex items-center gap-5">
                    <div class="relative h-28 w-28 shrink-0">
                        <svg viewBox="0 0 120 120" class="h-28 w-28 -rotate-90">
                            <circle class="donut-track" cx="60" cy="60" r="52" fill="none" stroke-width="10" />
                            <circle
                                cx="60"
                                cy="60"
                                r="52"
                                fill="none"
                                stroke="rgb(var(--brand-500))"
                                stroke-width="10"
                                stroke-linecap="round"
                                stroke-dasharray="{{ round($circumference, 2) }}"
                                stroke-dashoffset="{{ round($progressOffset, 2) }}"
                            />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-[25px] font-semibold leading-none tracking-[-0.03em] tabular-nums text-ink">{{ $project->progress_percent }}%</span>
                            <span class="mt-1 text-[9px] font-bold uppercase tracking-[0.08em] text-faint">Progres</span>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-muted">Penyelesaian</p>
                        <p class="mt-1 text-[22px] font-semibold leading-none tracking-[-0.02em] tabular-nums text-ink">{{ $doneTasks }}<span class="text-[13px] font-medium text-faint">/{{ $totalTasks }}</span></p>
                        <p class="mt-1 text-[11px] text-muted">tugas selesai</p>
                        <p class="mt-2 flex items-center gap-1.5 text-[10.5px] font-medium text-faint">
                            <x-icon name="trending-up" class="h-3.5 w-3.5" />
                            {{ $doneThisWeek }} selesai minggu ini
                        </p>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2 border-t border-line-soft pt-3.5">
                    <div class="rounded-lg bg-[#FAFBFC] px-3 py-2">
                        <p class="text-[9.5px] font-medium text-faint">Deadline</p>
                        <p class="mt-0.5 text-[11.5px] font-semibold text-ink">{{ $project->deadline?->translatedFormat('d M Y') ?? '—' }}</p>
                    </div>
                    <div class="rounded-lg bg-[#FAFBFC] px-3 py-2">
                        <p class="text-[9.5px] font-medium text-faint">Sisa waktu</p>
                        <p class="mt-0.5 text-[11.5px] font-semibold {{ $daysLeft !== null && $daysLeft < 0 && $project->status !== 'selesai' ? 'text-[#AE2E24]' : 'text-ink' }}">
                            @if ($daysLeft === null)
                                —
                            @elseif ($project->status === 'selesai')
                                Selesai
                            @elseif ($daysLeft < 0)
                                Lewat {{ abs($daysLeft) }} hari
                            @else
                                {{ $daysLeft }} hari lagi
                            @endif
                        </p>
                    </div>
                </div>
            </section>

            <section class="card" data-tour="project-final">
                <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                    <div>
                        <h2 class="card-title">Rencana task final</h2>
                        <p class="mt-0.5 text-[11px] text-muted">Kunci susunan tugas sebelum dibagikan.</p>
                    </div>
                    @if ($project->isFinalized())
                        <span class="badge badge-green"><x-icon name="lock" class="h-2.5 w-2.5" />Final</span>
                    @else
                        <span class="badge badge-amber">Draft</span>
                    @endif
                </div>
                <div class="space-y-3 px-5 py-4">
                    <p class="text-[11.5px] leading-5 text-muted">
                        @if ($project->isFinalized())
                            Rencana tugas sudah dikunci pada {{ $project->tasks_finalized_at->translatedFormat('d M Y, H:i') }}. Tautan publik dapat dibagikan.
                        @else
                            Pastikan seluruh tugas dan fase sudah sesuai. Setelah final, susunan rencana dapat dibuka kembali bila ada perubahan.
                        @endif
                    </p>
                    <form method="POST" action="{{ route('projects.final.toggle', $project) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="{{ $project->isFinalized() ? 'btn-secondary' : 'btn-primary' }} btn-sm">
                            <x-icon :name="$project->isFinalized() ? 'refresh' : 'check-circle'" class="h-3.5 w-3.5" />
                            {{ $project->isFinalized() ? 'Buka rencana final' : 'Tandai rencana final' }}
                        </button>
                    </form>
                    @if (! $project->tasks()->exists())
                        <p class="text-[10px] leading-4 text-faint">Tambahkan minimal satu tugas sebelum menandai rencana final.</p>
                    @endif
                </div>
            </section>

            <section class="card" data-tour="project-share">
                <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                    <div>
                        <h2 class="card-title">Tautan publik</h2>
                        <p class="mt-0.5 text-[11px] text-muted">Bagikan progres tanpa login.</p>
                    </div>
                    @if ($project->isPublic())
                        <span class="badge badge-green">Aktif</span>
                    @else
                        <span class="badge badge-gray">Nonaktif</span>
                    @endif
                </div>
                <div class="space-y-3 px-5 py-4" x-data="{ copied: false }">
                    @if ($project->isPublic())
                        <div class="flex items-center gap-2">
                            <input type="text" readonly value="{{ $project->public_url }}" class="input h-8 bg-[#FAFBFC] font-mono text-[10px] text-muted" onclick="this.select()">
                            <button
                                type="button"
                                class="btn-secondary btn-sm shrink-0"
                                data-url="{{ $project->public_url }}"
                                @click="navigator.clipboard.writeText($el.dataset.url).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                            >
                                <x-icon name="copy" class="h-3 w-3" />
                                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>
                        </div>
                        <a href="{{ $project->public_url }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-1.5 text-[11px] font-semibold text-brand-600 hover:text-brand-700">
                            <x-icon name="external-link" class="h-3 w-3" />
                            Buka halaman publik
                        </a>
                    @else
                        <p class="text-[11.5px] leading-5 text-muted">
                            @if ($project->isFinalized())
                                Aktifkan tautan agar klien dapat memantau progres. Data internal tidak akan pernah ditampilkan.
                            @else
                                Kunci rencana task final terlebih dahulu sebelum mengaktifkan tautan publik.
                            @endif
                        </p>
                    @endif

                    <div class="flex flex-wrap items-center gap-2 border-t border-line-soft pt-3">
                        <form method="POST" action="{{ route('projects.public.toggle', $project) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="{{ $project->isPublic() ? 'btn-danger-soft btn-sm' : 'btn-primary btn-sm' }}" @disabled(! $project->isFinalized() && ! $project->isPublic())>
                                <x-icon :name="$project->isPublic() ? 'eye-off' : 'eye'" class="h-3.5 w-3.5" />
                                {{ $project->isPublic() ? 'Nonaktifkan' : 'Aktifkan tautan' }}
                            </button>
                        </form>
                        @if ($project->public_token)
                            <form method="POST" action="{{ route('projects.public.regenerate', $project) }}" onsubmit="return confirm('Buat tautan publik baru? Tautan lama langsung tidak berlaku.')">
                                @csrf
                                <button type="submit" class="btn-secondary btn-sm">
                                    <x-icon name="refresh" class="h-3.5 w-3.5" />
                                    Ganti tautan
                                </button>
                            </form>
                        @endif
                    </div>
                    <p class="flex items-start gap-1.5 text-[10px] leading-4 text-faint">
                        <x-icon name="shield" class="mt-px h-3 w-3 shrink-0" />
                        Menonaktifkan tautan langsung memblokir akses ke halaman publik.
                    </p>
                </div>
            </section>

            <section class="card scroll-mt-24" id="milestone">
                <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                    <div>
                        <h2 class="card-title">Milestone</h2>
                        <p class="mt-0.5 text-[11px] text-muted">Tonggak penting proyek.</p>
                    </div>
                    <span class="badge badge-gray">{{ $doneMilestones }}/{{ $project->milestones->count() }}</span>
                </div>
                <div class="px-5 py-4">
                    @if ($project->milestones->isEmpty())
                        <p class="py-2 text-[11.5px] text-faint">Belum ada milestone.</p>
                    @else
                        <ul class="space-y-2.5">
                            @foreach ($project->milestones as $milestone)
                                <li class="group flex items-start gap-2.5">
                                    <form method="POST" action="{{ route('milestones.toggle', $milestone) }}" class="mt-0.5 shrink-0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="flex h-4 w-4 items-center justify-center rounded-full border transition {{ $milestone->is_completed ? 'border-ink bg-ink text-surface' : 'border-[#C1C7D0] bg-white text-transparent hover:border-line-strong' }}" aria-label="Tandai milestone">
                                            <x-icon name="check" class="h-2.5 w-2.5" />
                                        </button>
                                    </form>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-[11.5px] font-medium leading-5 {{ $milestone->is_completed ? 'text-faint line-through' : 'text-ink' }}">{{ $milestone->title }}</p>
                                        <p class="flex items-center gap-1 text-[9.5px] {{ $milestone->isOverdue() ? 'font-semibold text-[#AE2E24]' : 'text-faint' }}">
                                            <x-icon name="calendar" class="h-2.5 w-2.5" />
                                            {{ $milestone->due_date?->translatedFormat('d M Y') ?? 'Tanpa tanggal' }}
                                            @if ($milestone->isOverdue())
                                                · terlambat
                                            @endif
                                        </p>
                                    </div>
                                    <form method="POST" action="{{ route('milestones.destroy', $milestone) }}" class="shrink-0 opacity-0 transition group-hover:opacity-100">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="icon-btn h-6 w-6 text-faint hover:text-[#AE2E24]" title="Hapus milestone" aria-label="Hapus milestone">
                                            <x-icon name="x" class="h-3 w-3" />
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <form method="POST" action="{{ route('projects.milestones.store', $project) }}" class="mt-4 space-y-2 border-t border-line-soft pt-3.5">
                        @csrf
                        <input type="text" name="title" required maxlength="160" value="{{ old('title') }}" placeholder="Tambah milestone..." class="input h-8 text-[11.5px]">
                        @error('title')<p class="text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                        <div class="flex items-center gap-2">
                            <input type="date" name="due_date" value="{{ old('due_date') }}" class="input h-8 flex-1 text-[11px]">
                            <button type="submit" class="btn-secondary btn-sm shrink-0">
                                <x-icon name="plus" class="h-3 w-3" />
                                Tambah
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="card scroll-mt-24" id="revisi">
                <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                    <div>
                        <h2 class="card-title">Revisi</h2>
                        <p class="mt-0.5 text-[11px] text-muted">Permintaan perubahan dari halaman publik.</p>
                    </div>
                    <span class="badge badge-gray">{{ $project->revisions->count() }}</span>
                </div>
                <div class="px-5 py-4">
                    @if ($project->revisions->isEmpty())
                        <p class="py-2 text-[11.5px] text-faint">Belum ada revisi dari klien.</p>
                    @else
                        <div class="space-y-4">
                            @foreach ($project->revisions as $revision)
                                <div class="rounded-lg border border-line p-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="flex flex-wrap items-center gap-x-2 text-[10px] font-bold uppercase tracking-[0.06em] text-muted">
                                                <span>#{{ $revision->number }}</span>
                                                <span>{{ $revision->submitted_at?->translatedFormat('d M Y') }}</span>
                                            </p>
                                            <p class="mt-1 text-[12.5px] font-semibold leading-5 text-ink">{{ $revision->title }}</p>
                                        </div>
                                        <x-revision-status :status="$revision->status" class="shrink-0" />
                                    </div>
                                    <p class="mt-1.5 text-[11px] leading-5 text-muted">{{ $revision->description }}</p>
                                    @if ($revision->related_label)
                                        <p class="mt-1.5 flex items-center gap-1 text-[10.5px] font-medium text-subtle">
                                            <x-icon name="link" class="h-3 w-3" />
                                            {{ $revision->related_label }}
                                        </p>
                                    @endif
                                    @if ($revision->response_note)
                                        <div class="mt-2 rounded-md bg-[#FAFBFC] p-2.5">
                                            <p class="text-[9.5px] font-bold uppercase tracking-[0.06em] text-muted">Respons internal</p>
                                            <p class="mt-0.5 text-[11px] leading-5 text-subtle">{{ $revision->response_note }}</p>
                                            @if ($revision->responder)
                                                <p class="mt-1 text-[10px] text-faint">{{ $revision->responder->name }} — {{ $revision->responded_at?->translatedFormat('d M Y, H:i') }}</p>
                                            @endif
                                        </div>
                                    @endif
                                    <details class="mt-2">
                                        <summary class="cursor-pointer text-[11px] font-semibold text-brand-600 hover:text-brand-700">Perbarui status &amp; respons</summary>
                                        <form method="POST" action="{{ route('revisions.update', $revision) }}" class="mt-2 space-y-2">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="select h-8 text-[11.5px]">
                                                @foreach (\App\Models\Revision::STATUSES as $value => $label)
                                                    <option value="{{ $value }}" @selected(old('status', $revision->status) === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <textarea name="response_note" rows="2" maxlength="2000" class="textarea min-h-[64px] text-[11.5px]" placeholder="Catatan respons untuk tim internal...">{{ old('response_note', $revision->response_note) }}</textarea>
                                            @error('status')<p class="text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                                            @error('response_note')<p class="text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                                            <button type="submit" class="btn-secondary btn-sm">
                                                <x-icon name="check" class="h-3 w-3" />
                                                Simpan
                                            </button>
                                        </form>
                                    </details>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                    <div>
                        <h2 class="card-title">Klien</h2>
                        <p class="mt-0.5 text-[11px] text-muted">Hanya untuk tim internal.</p>
                    </div>
                    <span class="badge badge-gray"><x-icon name="lock" class="h-2.5 w-2.5" />Internal</span>
                </div>
                <div class="px-5 py-4">
                    <a href="{{ route('clients.show', $project->client) }}" class="flex items-center gap-2.5 rounded-lg border border-line p-2.5 transition hover:border-line-strong hover:bg-surface-muted">
                        <x-avatar :user="null" :name="$project->client?->name ?? '?'" size="h-8 w-8" text="text-[10px]" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[12px] font-semibold text-ink">{{ $project->client?->name ?? 'Tanpa klien' }}</p>
                            <p class="truncate text-[10.5px] text-muted">{{ $project->client?->company ?: 'Tanpa perusahaan' }}</p>
                        </div>
                        <x-icon name="chevron-right" class="h-3.5 w-3.5 text-faint" />
                    </a>
                    @if ($project->client)
                        <div class="mt-3 flex items-center justify-between text-[10.5px]">
                            <span class="text-muted">Status klien</span>
                            <x-status-badge type="client" :status="$project->client->status" />
                        </div>
                        @if ($project->isReferralProject())
                            <div class="mt-3 space-y-2 border-t border-line-soft pt-3 text-[10.5px]">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-muted">Sumber klien</span>
                                    <x-status-badge type="source" status="referral" />
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-muted">Perujuk</span>
                                    <span class="text-right font-medium text-ink">{{ $project->client->referred_by ?: '—' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-muted">Penerima komisi</span>
                                    <span class="text-right font-medium text-ink">{{ $project->client->commission_eligible_to ?: '—' }}</span>
                                </div>
                                <p class="pt-1 text-[10px] leading-4 text-faint">Data referral ini terbaca dari klien dan dipakai pada perhitungan keuangan proyek.</p>
                            </div>
                        @endif
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Detail</h2>
                </div>
                <dl class="space-y-3 px-5 py-4 text-[11.5px]">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Project Manager</dt>
                        <dd class="text-right font-medium text-ink">{{ $project->manager?->name ?? 'Belum ditentukan' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Dibuat oleh</dt>
                        <dd class="font-medium text-ink">{{ $project->creator?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Dibuat pada</dt>
                        <dd class="font-medium text-ink">{{ $project->created_at->translatedFormat('d M Y') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Terakhir diperbarui</dt>
                        <dd class="font-medium text-ink">{{ $project->updated_at->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Anggota terlibat</dt>
                        <dd class="font-medium text-ink"><a href="{{ route('projects.team', $project) }}" class="text-brand-600 hover:text-brand-700">{{ $members->count() }} orang</a></dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>
</div>
@endsection
