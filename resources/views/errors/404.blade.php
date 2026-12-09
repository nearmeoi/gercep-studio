@extends('layouts.guest')

@section('title', 'Halaman tidak ditemukan')

@section('content')
<div class="flex min-h-screen items-center justify-center px-4 py-10">
    <div class="w-full max-w-md rounded-2xl border border-line bg-white p-8 text-center shadow-card">
        <div class="mx-auto w-fit text-faint">
            <x-icon name="search" class="h-7 w-7" />
        </div>
        <p class="mt-5 text-[11px] font-bold uppercase tracking-[0.1em] text-faint">Error 404</p>
        <h1 class="mt-1 text-xl font-semibold tracking-[-0.02em] text-ink">Halaman tidak ditemukan</h1>
        <p class="mt-2 text-[13px] leading-6 text-muted">Tautan ini mungkin sudah dinonaktifkan, kedaluwarsa, atau tidak pernah ada. Silakan hubungi tim Gercep jika Anda membutuhkan akses.</p>
        <a href="{{ url('/') }}" class="btn-secondary mt-6 w-full justify-center">Ke halaman utama</a>
    </div>
</div>
@endsection
