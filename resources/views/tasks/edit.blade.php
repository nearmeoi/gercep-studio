@extends('layouts.app')

@section('title', 'Edit tugas · '.$task->title)
@section('section', 'Proyek')

@php $project = $task->project; @endphp

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <x-back :href="route('projects.show', $project)" :label="$project->name" />
            <h1 class="page-title">Edit tugas</h1>
            <p class="mt-1 text-[13.5px] text-muted">{{ $project->name }} · perbarui detail, PIC, atau status pekerjaan.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('projects.show', $project) }}#fase-{{ $task->phase }}" class="btn-secondary">Batal</a>
            <button type="submit" form="task-form" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" />
                Simpan perubahan
            </button>
        </div>
    </div>

    <form id="task-form" method="POST" action="{{ route('tasks.update', $task) }}">
        @csrf
        @method('PUT')
        @include('tasks._form', ['project' => $project, 'task' => $task, 'users' => $users])
    </form>
</div>
@endsection
