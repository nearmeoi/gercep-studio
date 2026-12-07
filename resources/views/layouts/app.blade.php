<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="preload" href="{{ asset('fonts/PlusJakartaSans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
</head>
<body
    class="min-h-screen bg-canvas"
    :class="mobileNav ? 'overflow-hidden' : ''"
    x-data="{ mobileNav: false, quickCreate: false, userMenu: false, help: false, sidebarCollapsed: false, globalSearch: false, searchQuery: '', notificationsOpen: false, scheduleOpen: false, settingsOpen: false }"
    @open-help.window="help = true"
    @keydown.escape.window="mobileNav = false; globalSearch = false; notificationsOpen = false; scheduleOpen = false; settingsOpen = false"
>
    <x-app-rail />
    <x-app-sidebar />
    <x-global-search />

    <div
        class="app-main-wrap min-h-screen transition-[padding-left] duration-200 lg:pl-[var(--sidebar-offset)]"
        style="--sidebar-offset: 328px"
        :style="`--sidebar-offset: ${sidebarCollapsed ? '64px' : '328px'}`"
    >
        <x-topbar />

        <main class="app-main mx-auto w-full max-w-[1500px] px-4 py-6 sm:px-6 lg:px-8 lg:py-7">
            @yield('content')
        </main>
    </div>

    <x-toast />

    <div
        x-show="help"
        x-cloak
        x-transition.opacity.duration.150ms
        @keydown.escape.window="help = false"
        class="app-help fixed inset-0 z-[90] flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="help-title"
    >
        <div class="absolute inset-0 bg-navy-950/45 backdrop-blur-[2px]" @click="help = false"></div>
        <div class="relative max-h-[86vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-pop scrollbar-thin" x-transition>
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-info-soft text-brand-600">
                        <x-icon name="book-open" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 id="help-title" class="text-base font-semibold text-ink">Panduan singkat</h2>
                        <p class="text-xs text-muted">Dua modul, satu alur kerja.</p>
                    </div>
                </div>
                <button type="button" class="icon-btn" @click="help = false" aria-label="Tutup panduan">
                    <x-icon name="x" class="h-4 w-4" />
                </button>
            </div>

            <div class="mt-5 space-y-3">
                <div class="rounded-xl border border-line p-3.5">
                    <p class="flex items-center gap-2 text-[12.5px] font-semibold text-ink"><x-icon name="users" class="h-4 w-4 text-brand-500" /> Client Tracker</p>
                    <p class="mt-1 text-[12px] leading-5 text-muted">Catat lead, ubah status pipeline, dan simpan follow-up. Tanggal follow-up berikutnya otomatis masuk ke pengingat dashboard.</p>
                </div>
                <div class="rounded-xl border border-line p-3.5">
                    <p class="flex items-center gap-2 text-[12.5px] font-semibold text-ink"><x-icon name="folder" class="h-4 w-4 text-[#5E4DB2]" /> Project Management</p>
                    <p class="mt-1 text-[12px] leading-5 text-muted">Tugas dikelompokkan per fase. Progres proyek dihitung otomatis dari jumlah tugas yang berstatus Done. Laporan mingguan juga dibuat otomatis.</p>
                </div>
                <div class="rounded-xl border border-line p-3.5">
                    <p class="flex items-center gap-2 text-[12.5px] font-semibold text-ink"><x-icon name="globe" class="h-4 w-4 text-[#216E4E]" /> Tautan publik</p>
                    <p class="mt-1 text-[12px] leading-5 text-muted">Aktifkan tautan publik dari halaman proyek. Klien hanya melihat progres, milestone, daftar tugas, dan laporan mingguan — tanpa data internal.</p>
                </div>
                <div class="rounded-xl border border-line bg-[#FAFBFC] p-3.5">
                    <p class="flex items-center gap-2 text-[12.5px] font-semibold text-ink"><x-icon name="lock" class="h-4 w-4 text-[#7F5F01]" /> Akses</p>
                    <p class="mt-1 text-[12px] leading-5 text-muted">Staff dapat membuat dan mengubah klien, proyek, dan tugas. Hanya Direktur/Admin yang dapat mengelola pengguna dan menghapus data.</p>
                </div>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="button" class="btn-primary" @click="help = false">Mengerti</button>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
