@extends('layouts.app')

@section('title', 'Tambah relasi')
@section('section', 'Relasi')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <x-back :href="route('relations.index')" label="Relasi" />
            <h1 class="page-title">Tambah relasi</h1>
            <p class="mt-1 text-[13.5px] text-muted">Catat kontak baru, konteks perkenalan, dan jadwal follow-up berikutnya.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('relations.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" form="relation-form" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" />
                Simpan relasi
            </button>
        </div>
    </div>

    <form id="relation-form" method="POST" action="{{ route('relations.store') }}">
        @csrf
        @include('relations._form', ['relation' => $relation])
    </form>
</div>
@endsection
