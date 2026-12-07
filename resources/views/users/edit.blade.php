@extends('layouts.app')

@section('title', 'Edit pengguna')
@section('section', 'Pengguna')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
                <a href="{{ route('users.index') }}" class="hover:text-subtle">Pengguna</a>
                <span>/</span>
                <span class="font-mono">{{ $user->employee_code }}</span>
                <span>/</span>
                <span>Edit</span>
            </div>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.03em] text-ink">Edit pengguna</h1>
            <p class="mt-1 text-[13px] text-muted">Perbarui identitas, role, dan status akun {{ $user->name }}.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" form="user-form" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" />
                Simpan perubahan
            </button>
        </div>
    </div>

    <form id="user-form" method="POST" action="{{ route('users.update', $user) }}">
        @csrf
        @method('PUT')
        @include('users._form', ['user' => $user])
    </form>

    <section class="card overflow-hidden">
        <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-warning-soft text-[#7F5F01]">
                <x-icon name="key" class="h-4 w-4" />
            </span>
            <div>
                <h2 class="card-title">Reset password</h2>
                <p class="text-[11px] text-muted">Password lama langsung tidak berlaku setelah disimpan.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('users.reset-password', $user) }}" class="field-section">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="new_password" class="label">Password baru</label>
                    <input id="new_password" name="password" type="password" required minlength="8" autocomplete="new-password" class="input @error('password') border-danger @enderror" placeholder="Minimal 8 karakter">
                    <x-field-error name="password" />
                </div>
                <div>
                    <label for="new_password_confirmation" class="label">Konfirmasi password baru</label>
                    <input id="new_password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="input" placeholder="Ulangi password baru">
                </div>
            </div>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="flex items-start gap-1.5 text-[10px] leading-4 text-faint">
                    <x-icon name="shield" class="mt-px h-3 w-3 shrink-0" />
                    Sesi login aktif pengguna akan dihapus jika menggunakan session database.
                </p>
                <button type="submit" class="btn-danger-soft shrink-0 self-start sm:self-auto">
                    <x-icon name="refresh" class="h-3.5 w-3.5" />
                    Reset password
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
