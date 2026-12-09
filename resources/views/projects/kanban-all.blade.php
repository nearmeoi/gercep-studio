@extends('layouts.app')

@section('title', 'Kanban lintas proyek')
@section('section', 'Proyek')

@section('content')
<div class="space-y-5">
    <div>
        <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
            <a href="{{ route('projects.index') }}" class="hover:text-subtle">Proyek</a>
            <span>/</span>
            <span>Kanban lintas proyek</span>
        </div>
        <div class="mt-2 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="text-[26px] font-semibold tracking-[-0.03em] text-ink">Kanban lintas proyek</h1>
                <p class="mt-1 max-w-2xl text-[13px] text-muted">Semua tugas dari proyek yang dapat Anda akses dalam satu papan. Tarik kartu untuk memperbarui status dan progres proyek asalnya.</p>
            </div>
            <a href="{{ route('projects.index') }}" class="btn-secondary self-start lg:self-auto">
                <x-icon name="folder" class="h-4 w-4" />
                Daftar proyek
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('projects.kanban.all') }}" class="card p-4">
        <div class="grid gap-3 md:grid-cols-12 md:items-end">
            <div class="md:col-span-5">
                <label for="kanban-q" class="label">Cari tugas</label>
                <div class="flex items-center gap-2 rounded-lg border border-line bg-surface px-3 py-2">
                    <x-icon name="search" class="h-4 w-4 shrink-0 text-faint" />
                    <input id="kanban-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[13px] text-ink outline-none placeholder:text-faint focus:ring-0" placeholder="Judul tugas, proyek, atau PIC...">
                </div>
            </div>
            <div class="md:col-span-4">
                <label for="kanban-project" class="label">Proyek</label>
                <select id="kanban-project" name="project_id" class="select">
                    <option value="">Semua proyek</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((int) ($filters['project_id'] ?? 0) === $project->id)>{{ $project->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="flex h-[38px] cursor-pointer items-center gap-2 rounded-lg border border-line bg-surface px-3 text-[12.5px] font-medium text-subtle">
                    <input type="checkbox" name="mine" value="1" class="h-4 w-4 rounded border-line text-brand-500 focus:ring-brand-300" @checked(request()->boolean('mine'))>
                    Tugas saya
                </label>
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <button type="submit" class="btn-primary btn-sm">
                <x-icon name="filter" class="h-3.5 w-3.5" />
                Terapkan filter
            </button>
            @if (request()->hasAny(['q', 'project_id', 'mine']))
                <a href="{{ route('projects.kanban.all') }}" class="btn-secondary btn-sm">Reset</a>
            @endif
            <p class="text-[11px] text-faint">Filter hanya menyaring tampilan; hak akses tetap mengikuti kebijakan proyek dan tugas.</p>
        </div>
    </form>

    <div class="card flex flex-wrap items-center justify-between gap-3 px-5 py-4" data-tour="kanban-all">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-surface-hover text-subtle">
                <x-icon name="columns" class="h-5 w-5" />
            </span>
            <div>
                <p class="text-[12.5px] font-semibold text-ink" data-kanban-total>{{ $taskCount }} tugas di papan ini</p>
                <p class="mt-0.5 text-[11px] text-muted" data-kanban-progress>{{ $taskCount === 0 ? 0 : round(($doneCount / $taskCount) * 100) }}% progres · {{ $doneCount }} selesai</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="badge badge-gray">{{ $projects->count() }} proyek</span>
            @if (request()->boolean('mine'))
                <span class="badge badge-gray"><x-icon name="user" class="h-3 w-3" />Tugas saya</span>
            @endif
        </div>
    </div>

    <x-kanban-board :lanes="$lanes" scope="all" :show-project="true" empty-message="Tidak ada tugas pada filter ini." />

    <p class="flex items-start gap-1.5 text-[10px] leading-4 text-faint">
        <x-icon name="shield" class="mt-px h-3 w-3 shrink-0" />
        Setiap perubahan status tetap melewati TaskPolicy dan memperbarui progres proyek asal. Filter tidak mengubah batas akses.
    </p>
</div>
@endsection
