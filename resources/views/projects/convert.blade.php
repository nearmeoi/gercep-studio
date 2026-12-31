@extends('layouts.app')

@section('title', 'Jadikan Proyek')
@section('section', 'Klien')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <x-back :href="route('clients.show', $conversionClient)" :label="$conversionClient->name" />
            <h1 class="page-title">Jadikan Proyek</h1>
            <p class="mt-1 text-[13.5px] text-muted">Nama dan deskripsi sudah diisi dari data calon proyek. Periksa dan sesuaikan sebelum menyimpan.</p>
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
