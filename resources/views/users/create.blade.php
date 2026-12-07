@extends('layouts.app')

@section('title', 'Pengguna baru')
@section('section', 'Pengguna')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
                <a href="{{ route('users.index') }}" class="hover:text-subtle">Pengguna</a>
                <span>/</span>
                <span>Baru</span>
            </div>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.03em] text-ink">Tambah pengguna</h1>
            <p class="mt-1 text-[13px] text-muted">Buat akun untuk anggota tim dan tentukan kode karyawannya.</p>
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
