@extends('layouts.app')

@section('title', 'Edit klien')
@section('section', 'Klien')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <x-back :href="route('clients.show', $client)" :label="$client->name" />
            <h1 class="page-title">Edit klien</h1>
            <p class="mt-1 text-[13.5px] text-muted">Perbarui data kontak, status pipeline, dan informasi komisi.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('clients.show', $client) }}" class="btn-secondary">Batal</a>
            <button type="submit" form="client-form" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" />
                Simpan perubahan
            </button>
        </div>
    </div>

    <form id="client-form" method="POST" action="{{ route('clients.update', $client) }}">
        @csrf
        @method('PUT')
        @include('clients._form', ['client' => $client])
    </form>
</div>
@endsection
