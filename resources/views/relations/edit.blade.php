@extends('layouts.app')

@section('title', 'Edit relasi')
@section('section', 'Relasi')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <x-back :href="route('relations.show', $relation)" :label="$relation->relation_code" />
            <h1 class="page-title">Edit relasi</h1>
            <p class="mt-1 text-[13.5px] text-muted">Perbarui data kontak dan status hubungan dengan {{ $relation->full_name }}.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('relations.show', $relation) }}" class="btn-secondary">Batal</a>
            <button type="submit" form="relation-form" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" />
                Simpan perubahan
            </button>
        </div>
    </div>

    <form id="relation-form" method="POST" action="{{ route('relations.update', $relation) }}">
        @csrf
        @method('PUT')
        @include('relations._form', ['relation' => $relation])
    </form>
</div>
@endsection
