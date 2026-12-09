@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#F7F8F9] px-4 py-10">
    <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-[#E9F2FF] blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 -right-24 h-72 w-72 rounded-full bg-[#E6F7F1] blur-3xl"></div>

    <div class="relative w-full max-w-[420px]" x-data="{ soon: false, showPassword: false }">
        <div class="rounded-2xl border border-line bg-white p-6 shadow-card sm:p-8">
            <div class="flex items-center gap-3">
                <x-brand-mark class="h-9 w-9" />
                <p class="text-sm font-bold tracking-[-0.01em] text-ink">Gercep Studio</p>
            </div>

            <h1 class="mt-5 text-[24px] font-semibold tracking-[-0.025em] text-ink">Masuk ke akun Anda</h1>

            @if ($googleConfigured)
                <a href="{{ route('auth.google') }}" class="btn-secondary mt-6 w-full justify-center py-2.5">
                    <x-google-icon class="h-[18px] w-[18px]" />
                    Login dengan Google
                </a>
            @else
                <button type="button" class="btn-secondary mt-6 w-full justify-center py-2.5" @click="soon = true">
                    <x-google-icon class="h-[18px] w-[18px]" />
                    Login dengan Google
                </button>
            @endif

            <div class="my-5 flex items-center gap-3">
                <span class="h-px flex-1 bg-line"></span>
                <span class="text-[10.5px] font-medium text-faint">atau</span>
                <span class="h-px flex-1 bg-line"></span>
            </div>

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="employee_code" class="label">Kode karyawan</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-faint">
                            <x-icon name="id-card" class="h-4 w-4" />
                        </span>
                        <input
                            id="employee_code"
                            name="employee_code"
                            type="text"
                            value="{{ old('employee_code') }}"
                            placeholder="Masukkan kode karyawan"
                            required
                            autofocus
                            autocomplete="username"
                            spellcheck="false"
                            class="input input-lg pl-9 font-mono uppercase tracking-[0.03em] placeholder:normal-case placeholder:tracking-normal @error('employee_code') border-danger @enderror"
                        >
                    </div>
                    <x-field-error name="employee_code" />
                </div>

                <div>
                    <label for="password" class="label">Password</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-faint">
                            <x-icon name="lock" class="h-4 w-4" />
                        </span>
                        <input
                            id="password"
                            name="password"
                            :type="showPassword ? 'text' : 'password'"
                            placeholder="Masukkan password"
                            required
                            autocomplete="current-password"
                            class="input input-lg px-9 @error('password') border-danger @enderror"
                        >
                        <button
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-faint hover:text-subtle"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        >
                            <x-icon name="eye" class="h-4 w-4" x-show="!showPassword" />
                            <x-icon name="eye-off" class="h-4 w-4" x-show="showPassword" x-cloak />
                        </button>
                    </div>
                    <x-field-error name="password" />
                </div>

                <button type="submit" class="btn-primary w-full justify-center py-2.5">
                    Masuk
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-[11px] font-medium text-faint">GercepTech 2026</p>

        <div
            x-show="soon"
            x-cloak
            x-transition
            class="fixed inset-x-4 bottom-5 z-50 mx-auto flex max-w-sm items-start gap-3 rounded-xl border border-brand-100 bg-white p-3.5 shadow-pop sm:inset-x-auto sm:right-6"
            role="status"
        >
            <span class="mt-0.5 shrink-0 text-brand-600">
                <x-icon name="google" class="h-4 w-4" />
            </span>
            <div class="flex-1">
                <p class="text-[12.5px] font-semibold text-ink">Login Google belum tersedia</p>
                <p class="mt-0.5 text-[11px] leading-5 text-muted">Silakan masuk menggunakan Kode Karyawan.</p>
            </div>
            <button type="button" class="rounded p-1 text-faint hover:bg-[#F1F2F4]" @click="soon = false" aria-label="Tutup">
                <x-icon name="x" class="h-3.5 w-3.5" />
            </button>
        </div>
    </div>
</div>
@endsection
