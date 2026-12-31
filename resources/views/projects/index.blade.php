@extends('layouts.app')

@section('title', 'Proyek')
@section('section', 'Proyek')

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="page-title">{{ $archived ? 'Arsip proyek' : 'Proyek' }}</h1>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
            <a href="{{ route('projects.create') }}" class="btn-primary" data-tour="project-add">
                <x-icon name="plus" class="h-4 w-4" />
                Proyek baru
            </a>
            <x-more-menu>
                <a href="{{ route('projects.index', $archived ? [] : ['arsip' => 1]) }}" class="menu-item">
                    <x-icon :name="$archived ? 'folder' : 'archive'" class="h-4 w-4 text-faint" />
                    {{ $archived ? 'Lihat proyek aktif' : 'Lihat yang diarsipkan' }}
                </a>
            </x-more-menu>
        </div>
    </div>

    <x-filter-bar :action="route('projects.index')" :value="$q" placeholder="Cari proyek atau klien" :fields="['status']" :hidden="['arsip' => $archived ? 1 : null]">
        <select name="status" class="select" aria-label="Status">
            <option value="">Semua status</option>
            @foreach (\App\Models\Project::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </x-filter-bar>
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
                <a href="{{ route('projects.show', $project) }}" class="card-interactive hue-card hue-{{ $project->id % 6 }} group flex flex-col p-5">
                    <div class="flex items-start justify-between gap-3">
                        <h2 class="line-clamp-2 text-[15.5px] font-bold leading-snug tracking-[-0.01em] text-ink">{{ $project->name }}</h2>
                        @if ($project->status !== \App\Models\Project::STATUS_BERJALAN)
                            <x-status-badge type="project" :status="$project->status" />
                        @endif
                    </div>
                    <p class="mt-1 truncate text-[13.5px] text-muted">{{ $project->client?->company ?: $project->client?->name ?? 'Tanpa klien' }}</p>

                    <div class="mt-auto pt-6">
                        <div class="mb-2 flex items-baseline justify-between gap-3">
                            <span class="text-[22px] font-bold leading-none tracking-[-0.02em] tabular-nums text-[rgb(var(--module))]">{{ $project->progress_percent }}%</span>
                            <span class="text-xs {{ $project->isOverdue() ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">{{ $project->deadline?->translatedFormat('d M Y') ?? 'Tanpa deadline' }}</span>
                        </div>
                        <x-progress-bar :value="$project->progress_percent" />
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
