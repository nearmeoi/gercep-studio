@extends('layouts.app')

@section('title', 'Pengaturan proyek')
@section('section', 'Proyek')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
                <a href="{{ route('projects.index') }}" class="hover:text-subtle">Proyek</a>
                <span>/</span>
                <a href="{{ route('projects.show', $project) }}" class="max-w-[180px] truncate hover:text-subtle">{{ $project->name }}</a>
                <span>/</span>
                <span>Pengaturan</span>
            </div>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.03em] text-ink">Pengaturan proyek</h1>
            <p class="mt-1 text-[13px] text-muted">Perbarui informasi proyek, jadwal, dan status.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('projects.show', $project) }}" class="btn-secondary">Batal</a>
            <button type="submit" form="project-form" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" />
                Simpan perubahan
            </button>
        </div>
    </div>

    <form id="project-form" method="POST" action="{{ route('projects.update', $project) }}">
        @csrf
        @method('PUT')
        @include('projects._form', ['project' => $project])
    </form>
</div>
@endsection
