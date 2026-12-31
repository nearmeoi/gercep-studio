@extends('layouts.app')

@section('title', 'Proyek')
@section('section', 'Proyek')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-faint">
                <a href="{{ route('dashboard') }}" class="hover:text-subtle">Beranda</a>
                <span>/</span>
                <span>Proyek</span>
            </div>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.03em] text-ink">{{ $archived ? 'Arsip proyek' : 'Proyek' }}</h1>
            <p class="mt-1 text-[13px] text-muted">Pantau progres, fase pekerjaan, dan laporan mingguan otomatis.</p>
        </div>
        <a href="{{ route('projects.create') }}" class="btn-primary self-start sm:self-auto" data-tour="project-add">
            <x-icon name="plus" class="h-4 w-4" />
            Proyek baru
        </a>
    </div>

    <nav class="view-switch" aria-label="Kelompok proyek">
        <a href="{{ route('projects.index') }}" @if (! $archived) aria-current="page" @endif>Aktif</a>
        <a href="{{ route('projects.index', ['arsip' => 1]) }}" @if ($archived) aria-current="page" @endif>
            <x-icon name="archive" class="h-3.5 w-3.5" />
            Diarsipkan
        </a>
    </nav>

    <div class="card p-3">
        <form method="GET" action="{{ route('projects.index') }}" class="flex flex-col gap-2 lg:flex-row lg:items-center">
            @if ($archived)
                <input type="hidden" name="arsip" value="1">
            @endif
            <div class="relative min-w-0 flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-faint">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama proyek, deskripsi, atau klien..." class="input pl-9">
            </div>
            <div class="flex items-center gap-2">
                <select name="status" class="select sm:w-44">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Project::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-secondary">
                    <x-icon name="filter" class="h-3.5 w-3.5" />
                    Terapkan
                </button>
                @if ($q || $status)
                    <a href="{{ route('projects.index', $archived ? ['arsip' => 1] : []) }}" class="btn-ghost btn-sm">Reset</a>
                @endif
            </div>
        </form>
    </div>

    @if ($projects->isEmpty())
        <div class="card">
            @if ($archived)
                <x-empty-state icon="archive" title="Arsip masih kosong" description="Proyek yang diarsipkan admin tersimpan di sini lengkap dengan tugas dan catatan keuangannya.">
                    <a href="{{ route('projects.index') }}" class="btn-secondary btn-sm">Lihat proyek aktif</a>
                </x-empty-state>
            @else
                <x-empty-state icon="folder" title="Belum ada proyek yang cocok" description="Ubah filter atau buat proyek baru untuk mulai memantau progres pekerjaan.">
                    <a href="{{ route('projects.create') }}" class="btn-secondary btn-sm">Buat proyek</a>
                </x-empty-state>
            @endif
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($projects as $project)
                <a href="{{ route('projects.show', $project) }}" class="card group flex flex-col p-5 transition hover:border-[#C1C7D0] hover:shadow-pop">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-hover text-[12px] font-bold text-subtle">
                            {{ strtoupper(mb_substr($project->name, 0, 2)) }}
                        </span>
                        <div class="flex items-center gap-1.5">
                            @if ($project->isPublic())
                                <span class="badge badge-green" title="Tautan publik aktif"><x-icon name="globe" class="h-3 w-3" />Publik</span>
                            @endif
                            <x-status-badge type="project" :status="$project->status" />
                        </div>
                    </div>

                    <h2 class="mt-3.5 line-clamp-2 text-[14px] font-semibold leading-5 text-ink group-hover:text-brand-600">{{ $project->name }}</h2>
                    <p class="mt-1 flex items-center gap-1.5 truncate text-xs text-muted">
                        <x-icon name="building" class="h-3 w-3 shrink-0 text-faint" />
                        {{ $project->client?->company ?: $project->client?->name ?? 'Tanpa klien' }}
                    </p>
                    <p class="mt-2 line-clamp-2 text-xs leading-5 text-muted">{{ $project->description ?: 'Belum ada deskripsi singkat.' }}</p>

                    <div class="mt-4">
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-faint">Progres</span>
                            <span class="text-xs font-semibold tabular-nums text-subtle">{{ $project->progress_percent }}%</span>
                        </div>
                        <x-progress-bar :value="$project->progress_percent" />
                    </div>

                    <div class="mt-auto flex items-center justify-between gap-2 border-t border-line-soft pt-3.5 text-xs">
                        <span class="flex items-center gap-1.5 text-muted">
                            <x-icon name="list-checks" class="h-3.5 w-3.5 text-faint" />
                            {{ $project->done_tasks_count }}/{{ $project->tasks_count }} tugas
                        </span>
                        <span class="flex items-center gap-1.5 {{ $project->isOverdue() ? 'font-semibold text-[#AE2E24]' : 'text-muted' }}">
                            <x-icon name="calendar" class="h-3.5 w-3.5" />
                            {{ $project->deadline?->translatedFormat('d M Y') ?? 'Tanpa deadline' }}
                        </span>
                    </div>
                </a>
            @endforeach
        </div>

        @if ($projects->hasPages())
            <div class="card px-5 py-3">
                {{ $projects->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
