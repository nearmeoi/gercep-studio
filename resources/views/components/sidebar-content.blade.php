@props(['mobile' => false])

@php
    $navOverdueCount = \App\Models\Client::overdueFollowUp()->count();
    $navActiveProjects = \App\Models\Project::query()
        ->where('status', \App\Models\Project::STATUS_BERJALAN)
        ->count();

    $isDashboard = request()->routeIs('dashboard');
    $isClients = request()->routeIs('clients.*');
    $isProjects = request()->routeIs('projects.*') || request()->routeIs('tasks.*');

    $isDaftarPengguna = request()->routeIs('users.index') && request()->boolean('daftar');
    $isPengguna = (request()->routeIs('users.index') && ! request()->boolean('daftar')) || request()->routeIs('users.edit');
    $isTambahPengguna = request()->routeIs('users.create');
@endphp

<div {{ $attributes->merge(['class' => 'flex h-full flex-col bg-white']) }}>
    <div class="flex min-h-[76px] shrink-0 items-center gap-3 border-b border-[#E2E8F0] px-4 py-4">
        <x-brand-mark class="h-9 w-9" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-[15px] font-bold leading-5 tracking-[-0.01em] text-[#1E293B]">Gercep Studio</p>
            <p class="mt-0.5 truncate text-[12px] font-medium leading-4 text-[#64748B]">Client &amp; Project Hub</p>
        </div>
        @if ($mobile)
            <button type="button" class="icon-btn -mr-1 shrink-0" @click="mobileNav = false" aria-label="Tutup menu">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        @else
            <button
                type="button"
                class="icon-btn -mr-1 shrink-0"
                @click="sidebarCollapsed = true"
                title="Ciutkan sidebar"
                aria-label="Ciutkan sidebar"
            >
                <x-icon name="chevron-left" class="h-4 w-4" />
            </button>
        @endif
    </div>

    @if ($mobile)
        <div class="flex items-center gap-1 border-b border-[#E2E8F0] px-3 py-2">
            <button
                type="button"
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-[#334155] transition hover:bg-[#F1F5F9] hover:text-[#0F172A] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#93C5FD]"
                @click="mobileNav = false; globalSearch = true; searchQuery = ''; $nextTick(() => $refs.globalSearchInput?.focus())"
                title="Pencarian global"
                aria-label="Pencarian global"
            >
                <x-icon name="search" class="h-5 w-5" />
            </button>

            <a
                href="{{ route('clients.index', ['overdue' => 1]) }}"
                class="relative flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-[#334155] transition hover:bg-[#F1F5F9] hover:text-[#0F172A] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#93C5FD]"
                title="Notifikasi"
                aria-label="Notifikasi: {{ $navOverdueCount }} follow-up terlambat"
            >
                <x-icon name="bell" class="h-5 w-5" />
                @if ($navOverdueCount > 0)
                    <span class="absolute right-0.5 top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#DC2626] px-1.5 text-[12px] font-bold leading-none text-white ring-2 ring-white">{{ $navOverdueCount }}</span>
                @endif
            </a>

            <a
                href="{{ route('projects.index') }}"
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-[#334155] transition hover:bg-[#F1F5F9] hover:text-[#0F172A] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#93C5FD]"
                title="Jadwal"
                aria-label="Jadwal"
            >
                <x-icon name="calendar" class="h-5 w-5" />
            </a>

            <button
                type="button"
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-[#334155] transition hover:bg-[#F1F5F9] hover:text-[#0F172A] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#93C5FD]"
                @click="mobileNav = false; $dispatch('open-help')"
                title="Bantuan"
                aria-label="Bantuan"
            >
                <x-icon name="help-circle" class="h-5 w-5" />
            </button>

            <a
                href="{{ auth()->user()->isDirector() ? route('users.edit', auth()->user()) : route('dashboard') }}"
                class="ml-auto flex h-11 w-11 shrink-0 items-center justify-center rounded-full ring-2 ring-[#E2E8F0] transition hover:ring-[#93C5FD] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#60A5FA]"
                title="{{ auth()->user()->name }} — {{ auth()->user()->employee_code }}"
                aria-label="Profil {{ auth()->user()->name }}"
            >
                <x-avatar :user="auth()->user()" size="h-8 w-8" text="text-[10px]" />
            </a>
        </div>
    @endif

    <nav class="scrollbar-thin flex-1 overflow-y-auto px-4 py-5" aria-label="Navigasi utama">
        <section>
            <p class="sidebar-label">RUANG KERJA</p>

            <div class="mt-2 space-y-1">
                <a href="{{ route('dashboard') }}" class="sidebar-link {{ $isDashboard ? 'sidebar-link-active' : '' }}" @if ($isDashboard) aria-current="page" @endif>
                    @if ($isDashboard)
                        <span class="absolute left-0 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-full bg-[#1D4ED8]" aria-hidden="true"></span>
                    @endif
                    <x-icon name="dashboard" class="h-[18px] w-[18px] shrink-0" />
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('clients.index') }}" class="sidebar-link {{ $isClients ? 'sidebar-link-active' : '' }}" @if ($isClients) aria-current="page" @endif>
                    @if ($isClients)
                        <span class="absolute left-0 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-full bg-[#1D4ED8]" aria-hidden="true"></span>
                    @endif
                    <x-icon name="users" class="h-[18px] w-[18px] shrink-0" />
                    <span>Klien</span>
                    @if ($navOverdueCount > 0)
                        <span class="sidebar-badge" aria-label="{{ $navOverdueCount }} follow-up terlambat">{{ $navOverdueCount }}</span>
                    @endif
                </a>

                <a href="{{ route('projects.index') }}" class="sidebar-link {{ $isProjects ? 'sidebar-link-active' : '' }}" @if ($isProjects) aria-current="page" @endif>
                    @if ($isProjects)
                        <span class="absolute left-0 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-full bg-[#1D4ED8]" aria-hidden="true"></span>
                    @endif
                    <x-icon name="folder" class="h-[18px] w-[18px] shrink-0" />
                    <span>Proyek</span>
                    @if ($navActiveProjects > 0)
                        <span class="sidebar-badge" aria-label="{{ $navActiveProjects }} proyek berjalan">{{ $navActiveProjects }}</span>
                    @endif
                </a>

                @if (auth()->user()->isDirector())
                    <a href="{{ route('users.index') }}" class="sidebar-link {{ $isPengguna ? 'sidebar-link-active' : '' }}" @if ($isPengguna) aria-current="page" @endif>
                        @if ($isPengguna)
                            <span class="absolute left-0 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-full bg-[#1D4ED8]" aria-hidden="true"></span>
                        @endif
                        <x-icon name="user" class="h-[18px] w-[18px] shrink-0" />
                        <span>Pengguna</span>
                    </a>
                @endif
            </div>
        </section>

        @if (auth()->user()->isDirector())
            <section class="mt-6">
                <p class="sidebar-label">AKSES</p>

                <div class="mt-2 space-y-1">
                    <a href="{{ route('users.index', ['daftar' => 1]) }}" class="sidebar-link {{ $isDaftarPengguna ? 'sidebar-link-active' : '' }}" @if ($isDaftarPengguna) aria-current="page" @endif>
                        @if ($isDaftarPengguna)
                            <span class="absolute left-0 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-full bg-[#1D4ED8]" aria-hidden="true"></span>
                        @endif
                        <x-icon name="list" class="h-[18px] w-[18px] shrink-0" />
                        <span>Daftar Pengguna</span>
                    </a>

                    <a href="{{ route('users.create') }}" class="sidebar-link {{ $isTambahPengguna ? 'sidebar-link-active' : '' }}" @if ($isTambahPengguna) aria-current="page" @endif>
                        @if ($isTambahPengguna)
                            <span class="absolute left-0 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-full bg-[#1D4ED8]" aria-hidden="true"></span>
                        @endif
                        <x-icon name="user-plus" class="h-[18px] w-[18px] shrink-0" />
                        <span>Tambah Pengguna</span>
                    </a>
                </div>
            </section>
        @endif
    </nav>

    @if (auth()->user()->isDirector())
        <div class="shrink-0 border-t border-[#E2E8F0] p-4">
            <div class="rounded-xl border border-[#BFDBFE] bg-[#EFF6FF] p-4">
                <div class="flex items-center gap-2">
                    <x-icon name="shield" class="h-[18px] w-[18px] shrink-0 text-[#1D4ED8]" />
                    <p class="text-[14px] font-bold leading-5 text-[#1E40AF]">Khusus Direktur/Admin</p>
                </div>
                <p class="mt-1.5 text-[13px] font-medium leading-[1.5] text-[#334155]">Kelola kode karyawan, role, dan reset password tim.</p>
            </div>
        </div>
    @endif
</div>
