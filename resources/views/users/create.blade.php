@extends('layouts.app')

@section('title', 'Pengguna baru')
@section('section', 'Pengguna')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <x-back :href="route('users.index')" label="Pengguna" />
            <h1 class="page-title">Tambah pengguna</h1>
            <p class="mt-1 text-[13.5px] text-muted">Buat akun untuk anggota tim dan tentukan kode karyawannya.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" form="user-form" class="btn-primary">
                <x-icon name="user-plus" class="h-4 w-4" />
                Buat akun
            </button>
        </div>
    </div>

    <form id="user-form" method="POST" action="{{ route('users.store') }}">
        @csrf
        @include('users._form', ['user' => $user])
    </form>
</div>
@endsection
