@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="grid min-h-screen lg:grid-cols-[1.05fr_0.95fr]">
    <section class="relative hidden overflow-hidden bg-navy-900 px-12 py-10 lg:flex lg:flex-col xl:px-16">
        <div class="absolute inset-0 bg-dots opacity-70"></div>
        <div class="pointer-events-none absolute -right-28 top-24 h-80 w-80 rounded-full bg-brand-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-[#1D7F8C]/20 blur-3xl"></div>
        <div class="pointer-events-none absolute right-14 top-16 opacity-[0.06]">
            <x-brand-mark class="h-72 w-72" />
        </div>

        <div class="relative flex items-center gap-3">
            <x-brand-mark class="h-9 w-9" />
            <div>
                <p class="text-sm font-bold tracking-[-0.01em] text-white">Gercep Studio</p>
                <p class="text-[10.5px] font-medium text-white/50">Client &amp; Project Hub</p>
            </div>
        </div>

        <div class="relative mt-auto max-w-xl pb-4">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-[10.5px] font-semibold text-white/70">
                <span class="h-1.5 w-1.5 rounded-full bg-[#57D9A3]"></span>
                Satu ruang kerja, dua modul
            </span>
            <h1 class="mt-5 text-[38px] font-semibold leading-[1.12] tracking-[-0.035em] text-white xl:text-[44px]">
                Kelola klien dan proyek,<br>
                <span class="text-[#85B8FF]">tanpa ribet.</span>
            </h1>
            <p class="mt-4 max-w-md text-[13.5px] leading-6 text-white/60">
                Catat lead, pantau follow-up, jalankan proyek, dan bagikan progres ke klien — semuanya dari satu tempat.
            </p>

            <div class="mt-8 grid gap-3">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/10 text-[#85B8FF]">
                        <x-icon name="users" class="h-4 w-4" />
                    </span>
                    <div>
                        <p class="text-[12.5px] font-semibold text-white/90">Pipeline klien yang jelas</p>
                        <p class="text-[11.5px] leading-5 text-white/45">Dari lead baru sampai deal, lengkap dengan riwayat follow-up.</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/10 text-[#57D9A3]">
                        <x-icon name="chart" class="h-4 w-4" />
                    </span>
                    <div>
                        <p class="text-[12.5px] font-semibold text-white/90">Progres &amp; laporan otomatis</p>
                        <p class="text-[11.5px] leading-5 text-white/45">Persentase proyek dan laporan mingguan dihitung dari update tugas.</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/10 text-[#F5CD47]">
                        <x-icon name="globe" class="h-4 w-4" />
                    </span>
                    <div>
                        <p class="text-[12.5px] font-semibold text-white/90">Tautan progres untuk klien</p>
                        <p class="text-[11.5px] leading-5 text-white/45">Aman, read-only, dan bisa dinonaktifkan kapan saja.</p>
                    </div>
                </div>
            </div>

            <div class="mt-10 max-w-md rounded-xl border border-white/10 bg-white/[0.06] p-4 backdrop-blur-sm">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#E9F2FF] text-[11px] font-bold text-brand-600">KN</span>
                        <div>
                            <p class="text-[11.5px] font-semibold text-white/90">Website Kopi Nusa</p>
                            <p class="text-[10px] text-white/40">Proyek berjalan · 14 tugas</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-semibold text-[#85B8FF]">36%</span>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-white/10">
                    <div class="h-full w-[36%] rounded-full bg-[#579DFF]"></div>
                </div>
            </div>
        </div>

        <div class="relative mt-auto flex items-center justify-between border-t border-white/10 pt-5 text-[10.5px] text-white/35">
            <span>Dibuat untuk tim kecil di Indonesia.</span>
            <span>Gercep Studio · {{ date('Y') }}</span>
        </div>
    </section>

    <section class="relative flex min-h-screen items-center justify-center bg-[#F7F8F9] px-4 py-10 sm:px-8">
        <div class="w-full max-w-[420px]" x-data="{ soon: false, showPassword: false }">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <x-brand-mark class="h-10 w-10" />
                <div>
                    <p class="text-sm font-bold text-ink">Gercep Studio</p>
                    <p class="text-[10.5px] text-muted">Client &amp; Project Hub</p>
                </div>
            </div>

            <div class="rounded-2xl border border-line bg-white p-6 shadow-card sm:p-8">
                <div>
                    <p class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-brand-600">Ruang kerja internal</p>
                    <h2 class="mt-2 text-[24px] font-semibold tracking-[-0.025em] text-ink">Masuk ke akun Anda</h2>
                    <p class="mt-1.5 text-[12.5px] leading-5 text-muted">Gunakan akun yang diberikan oleh Direktur/Admin.</p>
                </div>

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
                    <span class="text-[10.5px] font-medium text-faint">atau login dengan Kode Karyawan</span>
                    <span class="h-px flex-1 bg-line"></span>
                </div>

                <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="employee_code" class="label">Kode Karyawan</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-faint">
                                <x-icon name="id-card" class="h-4 w-4" />
                            </span>
                            <input
                                id="employee_code"
                                name="employee_code"
                                type="text"
                                value="{{ old('employee_code') }}"
                                placeholder="Contoh: DIR-001"
                                required
                                autofocus
                                autocomplete="username"
                                spellcheck="false"
                                class="input input-lg pl-9 font-mono uppercase tracking-[0.03em] @error('employee_code') border-danger @enderror"
                            >
                        </div>
                        <x-field-error name="employee_code" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="label">Password</label>
                            <span class="text-[10.5px] text-faint">Lupa password? Hubungi Admin.</span>
                        </div>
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

                    <label class="flex w-fit cursor-pointer items-center gap-2 text-[12px] font-medium text-subtle">
                        <input type="checkbox" name="remember" value="1" class="h-3.5 w-3.5 rounded border-[#C1C7D0] text-brand-500 focus:ring-brand-300" @checked(old('remember'))>
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="btn-primary w-full justify-center py-2.5">
                        Masuk
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </form>

                @if (app()->environment('local'))
                    <div class="mt-5 rounded-lg border border-dashed border-line bg-[#FAFBFC] p-3">
                        <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-faint">Akun demo lokal</p>
                        <div class="mt-1.5 grid grid-cols-2 gap-x-3 gap-y-1 font-mono text-[10.5px] text-muted">
                            <span>DIR-001 · Direktur</span><span>password</span>
                            <span>KRY-001 · Staff</span><span>password</span>
                            <span>KRY-002 · Staff</span><span>password</span>
                        </div>
                    </div>
                @endif
            </div>

            <p class="mt-5 text-center text-[10.5px] leading-5 text-faint">
                Akses hanya untuk tim internal Gercep Studio.<br>
                Dengan masuk, Anda menyetujui penggunaan data secara internal.
            </p>

            <div
                x-show="soon"
                x-cloak
                x-transition
                class="fixed inset-x-4 bottom-5 z-50 mx-auto flex max-w-sm items-start gap-3 rounded-xl border border-brand-100 bg-white p-3.5 shadow-pop sm:inset-x-auto sm:right-6"
                role="status"
            >
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-info-soft text-brand-600">
                    <x-icon name="google" class="h-4 w-4" />
                </span>
                <div class="flex-1">
                    <p class="text-[12.5px] font-semibold text-ink">Segera hadir</p>
                    <p class="mt-0.5 text-[11px] leading-5 text-muted">Login dengan Google belum dikonfigurasi. Silakan masuk menggunakan Kode Karyawan.</p>
                </div>
                <button type="button" class="rounded p-1 text-faint hover:bg-[#F1F2F4]" @click="soon = false" aria-label="Tutup">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>
    </section>
</div>
@endsection
