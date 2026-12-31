@extends('layouts.guest')

@section('title', 'Akses terbatas')

@section('content')
<div class="flex min-h-screen items-center justify-center px-4 py-10">
    <div class="w-full max-w-md rounded-2xl border border-line bg-surface p-8 text-center shadow-card">
        <div class="mx-auto w-fit text-[#7F5F01]">
            <x-icon name="lock" class="h-7 w-7" />
        </div>
        <h1 class="mt-4 text-xl font-semibold tracking-[-0.02em] text-ink">Akses terbatas</h1>
        <p class="mt-2 text-[13.5px] leading-6 text-muted">Akun Anda belum dibuka untuk halaman ini. Minta Direktur atau admin membukanya lewat Hak akses.</p>
        <a href="{{ route('portal') }}" class="btn-primary mt-6 w-full justify-center">Kembali ke portal</a>
    </div>
</div>
@endsection
