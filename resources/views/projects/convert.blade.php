@extends('layouts.app')

@section('title', 'Jadikan Proyek')
@section('section', 'Klien')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
                <a href="{{ route('clients.index') }}" class="hover:text-subtle">Klien</a>
                <span>/</span>
                <a href="{{ route('clients.show', $conversionClient) }}" class="max-w-[180px] truncate hover:text-subtle">{{ $conversionClient->name }}</a>
                <span>/</span>
                <span>Jadikan Proyek</span>
            </div>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.03em] text-ink">Jadikan Proyek</h1>
            <p class="mt-1 text-[13px] text-muted">Nama dan deskripsi sudah diisi dari data calon proyek. Periksa dan sesuaikan sebelum menyimpan.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('clients.show', $conversionClient) }}" class="btn-secondary">Batal</a>
            <button type="submit" form="project-form" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" />
                Simpan proyek
            </button>
        </div>
    </div>

    <form id="project-form" method="POST" action="{{ route('clients.projects.store', $conversionClient) }}">
        @csrf
        @include('projects._form', ['project' => $project, 'clients' => collect([$conversionClient]), 'conversionClient' => $conversionClient])
    </form>
</div>
@endsection
