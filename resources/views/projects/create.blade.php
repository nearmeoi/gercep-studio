@extends('layouts.app')

@section('title', 'Proyek baru')
@section('section', 'Proyek')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <x-back :href="route('projects.index')" label="Proyek" />
            <h1 class="page-title">Proyek baru</h1>
            <p class="mt-1 text-[13.5px] text-muted">Buat proyek untuk klien, lalu tambahkan tugas per fase.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('projects.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" form="project-form" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" />
                Buat proyek
            </button>
        </div>
    </div>

    <form id="project-form" method="POST" action="{{ route('projects.store') }}">
        @csrf
        @include('projects._form', ['project' => $project])
    </form>
</div>
@endsection
