@extends('layouts.app')

@section('title', 'Kanban · '.$project->name)
@section('section', 'Proyek')

@section('content')
<div class="space-y-5">
    <div>
        <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
            <a href="{{ route('projects.index') }}" class="hover:text-subtle">Proyek</a>
            <span>/</span>
            <a href="{{ route('projects.show', $project) }}" class="max-w-[220px] truncate hover:text-subtle">{{ $project->name }}</a>
            <span>/</span>
            <span>Kanban</span>
        </div>
        <div class="mt-2 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-[26px] font-semibold tracking-[-0.03em] text-ink">Papan Kanban</h1>
                    <x-status-badge type="project" :status="$project->status" />
                </div>
                <p class="mt-1 text-[13px] text-muted">Tarik kartu ke kolom berikutnya — status tugas dan progres proyek langsung tersinkron.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 self-start lg:self-auto">
                <a href="{{ route('projects.kanban.all') }}" class="btn-secondary">
                    <x-icon name="columns" class="h-4 w-4" />
                    Semua proyek
                </a>
                <a href="{{ route('projects.tasks.create', $project) }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" />
                    Tambah tugas
                </a>
            </div>
        </div>
    </div>

    <x-project-tabs :project="$project" />

    <div class="card flex flex-wrap items-center justify-between gap-3 px-5 py-4" data-tour="project-kanban">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-surface-hover text-subtle">
                <x-icon name="columns" class="h-5 w-5" />
            </span>
            <div>
                <p class="text-[12.5px] font-semibold text-ink" data-kanban-total>{{ $project->tasks->count() }} tugas di papan ini</p>
                <p class="mt-0.5 text-[11px] text-muted" data-kanban-progress>{{ $project->progress_percent }}% progres · {{ $project->tasks->where('status', 'done')->count() }} selesai</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <span class="badge badge-gray"><x-icon name="user" class="h-3 w-3" />{{ $project->manager?->name ?? 'Tanpa PM' }}</span>
            <a href="{{ route('projects.calendar', $project) }}" class="btn-secondary btn-sm">
                <x-icon name="calendar" class="h-3.5 w-3.5" />
                Kalender
            </a>
        </div>
    </div>

    <x-kanban-board :lanes="$lanes" scope="project" />

    <p class="flex items-start gap-1.5 text-[10px] leading-4 text-faint">
        <x-icon name="shield" class="mt-px h-3 w-3 shrink-0" />
        Papan ini hanya untuk tim internal. Perubahan status memengaruhi laporan mingguan dan progres yang tampil di tautan publik.
    </p>
</div>
@endsection
