@extends('layouts.app')

@section('title', 'Beranda')
@section('section', 'Beranda')

@section('content')
<div class="space-y-6">
    <header class="app-hero flex flex-col gap-5 p-6 sm:flex-row sm:items-end sm:justify-between sm:p-8">
        <img src="{{ asset('images/brand/logo-white.svg') }}" alt="" class="hero-mark">
        <div class="relative">
            <p class="hero-sub text-[14px] font-medium">{{ today()->translatedFormat('l, d F') }}</p>
            <h1 class="mt-0.5 text-[28px] font-bold leading-tight tracking-[-0.03em] text-white sm:text-[34px]">{{ $greeting }}, {{ explode(' ', auth()->user()->name)[0] }}</h1>
        </div>
        @can('module.attendance')
            <x-attendance-actions :current="$attendance" class="relative" />
        @endcan
    </header>

    <div class="grid items-start gap-5 lg:grid-cols-12">
        @can('module.projects')
        <section class="card p-2 pb-3 lg:col-span-7" data-tour="my-work" data-task-group>
            <div class="flex items-baseline justify-between gap-3 px-3 pb-2 pt-3">
                <h2 class="card-title">Pekerjaan saya</h2>
                @if ($myTaskCount > 0)
                    <p class="text-[13px] text-muted" data-group-count="left" data-total="{{ $myTaskCount }}" data-template="# belum selesai">{{ $myTaskCount }} belum selesai</p>
                @endif
            </div>
            @if ($myTasks->isEmpty())
                <x-empty-state icon="check-square" title="Belum ada tugas untuk Anda" description="Tugas yang ditugaskan kepada Anda akan muncul di sini." />
            @else
                @foreach ($myTasks as $task)
                    <x-task-row :task="$task" show-project />
                @endforeach
                <p class="when-all-done items-center gap-2 px-3 pt-3 text-[14px] font-semibold text-[var(--success-text)]"><x-icon name="sparkles" class="h-4 w-4" />Daftar ini beres semua.</p>
                @if ($myTaskCount > $myTasks->count())
                    <a href="{{ route('projects.kanban.all', ['mine' => 1]) }}" class="menu-item mt-1 text-brand-600">Lihat semua tugas saya</a>
                @endif
            @endif
        </section>
        @endcan

        <section class="card scroll-mt-20 p-2 {{ auth()->user()->hasModule('projects') ? 'lg:col-span-5' : 'lg:col-span-12' }}" id="perhatian">
            <h2 class="card-title px-3 pb-2 pt-3">Perlu perhatian</h2>
            <x-attention-list :attention="$attention" :limit="4" />
            @if ($todayFollowUps->isNotEmpty())
                <h3 class="px-3 pb-1 pt-4 text-[13px] font-medium text-muted">Follow-up hari ini</h3>
                @foreach ($todayFollowUps as $client)
                    <a href="{{ route('clients.show', $client) }}" class="row-link">
                        <x-avatar :user="null" :name="$client->name" size="h-9 w-9" text="text-xs" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[13.5px] font-semibold text-ink">{{ $client->name }}</span>
                            <span class="block truncate text-xs text-muted">{{ $client->company ?: 'Tanpa perusahaan' }}</span>
                        </span>
                    </a>
                @endforeach
            @endif
        </section>
    </div>

    @if ($activeProjects->isNotEmpty())
        <section>
            <div class="mb-3 flex items-baseline justify-between px-1">
                <h2 class="card-title">Proyek berjalan</h2>
                <a href="{{ route('projects.index') }}" class="text-[13.5px] font-semibold text-brand-600 hover:text-brand-700">Semua proyek</a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($activeProjects as $project)
                    <a href="{{ route('projects.show', $project) }}" class="card-interactive hue-card hue-{{ $project->id % 6 }} block p-5" data-project-progress="{{ $project->id }}">
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="truncate text-[14.5px] font-semibold text-ink">{{ $project->name }}</p>
                            <p class="text-[14.5px] font-bold tabular-nums text-[rgb(var(--module))]" data-progress-label>{{ $project->progress_percent }}%</p>
                        </div>
                        <x-progress-bar :value="$project->progress_percent" class="mt-3" />
                        <p class="mt-2.5 flex justify-between gap-3 text-xs text-muted">
                            <span><span data-progress-tasks>{{ $project->done_tasks_count }}/{{ $project->tasks_count }}</span> tugas</span>
                            <span class="{{ $project->isOverdue() ? 'font-semibold text-[var(--danger-text)]' : '' }}">{{ $project->deadline?->translatedFormat('d M Y') ?? 'Tanpa deadline' }}</span>
                        </p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
