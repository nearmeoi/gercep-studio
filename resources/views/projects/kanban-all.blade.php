@extends('layouts.app')

@section('title', 'Kanban lintas proyek')
@section('section', 'Proyek')

@section('content')
<div class="space-y-5">
    <div class="flex items-baseline justify-between gap-3">
        <h1 class="page-title">{{ request()->boolean('mine') ? 'Tugas saya' : 'Papan tugas' }}</h1>
        <p class="text-[13.5px] text-muted" data-tour="kanban-all"><span data-kanban-total>{{ $taskCount }} tugas di papan ini</span> · <span data-kanban-progress>{{ $taskCount === 0 ? 0 : round(($doneCount / $taskCount) * 100) }}% progres · {{ $doneCount }} selesai</span></p>
    </div>

    <x-filter-bar :action="route('projects.kanban.all')" :value="$filters['q'] ?? ''" placeholder="Cari tugas atau PIC" :fields="['project_id', 'mine']">
        <select name="project_id" class="select" aria-label="Proyek">
            <option value="">Semua proyek</option>
            @foreach ($projects as $project)
                <option value="{{ $project->id }}" @selected((int) ($filters['project_id'] ?? 0) === $project->id)>{{ $project->name }}</option>
            @endforeach
        </select>
        <label class="flex cursor-pointer items-center gap-2.5 px-1 py-1 text-[13.5px] font-medium text-subtle">
            <input type="checkbox" name="mine" value="1" class="h-4 w-4 rounded border-line text-brand-500 focus:ring-brand-300" @checked(request()->boolean('mine'))>
            Hanya tugas saya
        </label>
    </x-filter-bar>
    <x-kanban-board :lanes="$lanes" scope="all" :show-project="true" empty-message="Tidak ada tugas pada filter ini." />
</div>
@endsection
