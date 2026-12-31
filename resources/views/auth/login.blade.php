@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="login" x-data="{ showPassword: false, caps: false }">
    <div class="login-stage">
        <x-brand-logo class="login-logo" />
        <div class="login-words">
            <p class="text-[26px] font-bold leading-[1.1] tracking-[-0.035em] text-white sm:text-[32px] lg:text-[52px]">Gercep Studio</p>
            <p class="mt-2 max-w-[24ch] text-[15px] leading-6 text-white/80 lg:mt-4 lg:text-[19px] lg:leading-8">Proyek, klien, dan keuangan tim dalam satu tempat.</p>
        </div>
    </div>

    <main class="login-panel">
        <div class="login-form {{ $errors->any() ? 'login-form-error' : '' }}">
            <h1 class="text-[26px] font-bold leading-tight tracking-[-0.03em] text-ink lg:text-[30px]">Masuk ke akun Anda</h1>
            <p class="mt-1.5 text-[14px] text-muted">Pakai kode karyawan dari admin.</p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label for="employee_code" class="label">Kode karyawan</label>
                    <div class="login-field">
                        <x-icon name="id-card" class="h-[18px] w-[18px]" />
                        <input
                            id="employee_code"
                            name="employee_code"
                            type="text"
                            value="{{ old('employee_code') }}"
                            placeholder="Contoh: KRY-001"
                            required
                            @if (! old('employee_code')) autofocus @endif
                            autocomplete="username"
                            autocapitalize="characters"
                            spellcheck="false"
                            class="input uppercase placeholder:normal-case @error('employee_code') border-danger @enderror"
                        >
                    </div>
                    <x-field-error name="employee_code" />
                </div>

                <div>
                    <label for="password" class="label">Password</label>
                    <div class="login-field">
                        <x-icon name="lock" class="h-[18px] w-[18px]" />
                        <input
                            id="password"
                            name="password"
                            type="password"
                            :type="showPassword ? 'text' : 'password'"
                            placeholder="Masukkan password"
                            required
                            @if (old('employee_code')) autofocus @endif
                            autocomplete="current-password"
                            @keyup="caps = $event.getModifierState?.('CapsLock') ?? false"
                            @blur="caps = false"
                            class="input pr-12 @error('password') border-danger @enderror"
                        >
                        <button
                            type="button"
                            class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-xl text-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                            @click="showPassword = !showPassword"
                            aria-label="Tampilkan password"
                            :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        >
                            <x-icon name="eye" class="h-[18px] w-[18px]" x-show="!showPassword" />
                            <x-icon name="eye-off" class="h-[18px] w-[18px]" x-show="showPassword" x-cloak />
                        </button>
                    </div>
                    <p class="mt-1.5 text-xs font-medium text-[var(--warning-text)]" x-show="caps" x-cloak>Caps Lock sedang aktif.</p>
                    <x-field-error name="password" />
                </div>

                <button type="submit" class="btn-primary login-submit">
                    Masuk
                    <x-icon name="arrow-right" class="h-[18px] w-[18px]" />
                </button>
            </form>

            <p class="mt-8 text-[13px] text-muted">Lupa password? Minta admin mengatur ulang.</p>
        </div>
        <p class="login-foot">GercepTech {{ date('Y') }}</p>
    </main>
</div>
@endsection
