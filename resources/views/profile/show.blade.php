@extends('layouts.app')

@section('title', 'Profil & password')
@section('section', 'Profil')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <div class="flex items-center gap-4">
        <x-avatar :user="$user" size="h-14 w-14" text="text-base" />
        <div class="min-w-0">
            <h1 class="truncate text-[24px] font-semibold tracking-[-0.03em] text-ink">{{ $user->name }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-[13px] text-muted">
                {{ $user->employee_code }}
                <x-status-badge type="role" :status="$user->role" />
            </p>
        </div>
    </div>

    <section class="card">
        <div class="border-b border-line-soft px-5 py-4">
            <h2 class="card-title">Data akun</h2>
            <p class="mt-0.5 text-xs text-muted">Hubungi admin bila nama atau email perlu diubah.</p>
        </div>
        <dl class="grid gap-4 px-5 py-4 text-[13px] sm:grid-cols-2">
            <div>
                <dt class="text-xs text-muted">Nama</dt>
                <dd class="mt-0.5 font-medium text-ink">{{ $user->name }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs text-muted">Email</dt>
                <dd class="mt-0.5 truncate font-medium text-ink">{{ $user->email ?: '—' }}</dd>
            </div>
        </dl>
    </section>

    <section class="card">
        <div class="border-b border-line-soft px-5 py-4">
            <h2 class="card-title">Ganti password</h2>
            <p class="mt-0.5 text-xs text-muted">Minimal 8 karakter. Perangkat lain akan otomatis keluar.</p>
        </div>
        <form method="POST" action="{{ route('profile.password') }}" class="space-y-4 px-5 py-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="username" value="{{ $user->employee_code }}" autocomplete="username">
            <div>
                <label for="current_password" class="label">Password saat ini</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input @error('current_password') border-danger @enderror">
                <x-field-error name="current_password" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="label">Password baru</label>
                    <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="input @error('password') border-danger @enderror">
                    <x-field-error name="password" />
                </div>
                <div>
                    <label for="password_confirmation" class="label">Ulangi password baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="input">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="h-4 w-4" />
                    Simpan password
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
