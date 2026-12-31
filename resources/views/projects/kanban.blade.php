@extends('layouts.app')

@section('title', 'Papan · '.$project->name)
@section('section', 'Proyek')

@section('content')
<div class="space-y-5">
    <x-project-header :project="$project">
        <a href="{{ route('projects.tasks.create', $project) }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Tugas</a>
    </x-project-header>

    <x-project-tabs :project="$project" />

    <p class="text-[13.5px] text-muted" data-tour="project-kanban"><span data-kanban-total>{{ $project->tasks->count() }} tugas di papan ini</span> · <span data-kanban-progress>{{ $project->progress_percent }}% progres · {{ $project->tasks->where('status', 'done')->count() }} selesai</span></p>

    <x-kanban-board :lanes="$lanes" scope="project" :reorder-url="route('projects.tasks.reorder', $project)" />
</div>
@endsection
