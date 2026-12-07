@php
    $overdueCount = \App\Models\Client::overdueFollowUp()->count();

    $upcomingDeadlines = \App\Models\Project::query()
        ->whereNotNull('deadline')
        ->whereDate('deadline', '>=', today())
        ->orderBy('deadline')
        ->limit(3)
        ->get(['id', 'name', 'deadline']);
@endphp

<aside class="app-rail fixed inset-y-0 left-0 z-40 hidden w-16 flex-col items-center bg-[#0B1220] lg:flex">
    <a
        href="{{ route('dashboard') }}"
        class="flex h-16 w-full shrink-0 items-center justify-center border-b border-white/10"
        title="Gercep Studio"
        aria-label="Gercep Studio — Beranda"
    >
        <x-brand-mark class="h-9 w-9" />
    </a>

    <div class="flex w-full flex-col items-center gap-1 px-2 py-4">
        <div class="relative">
            <button
                type="button"
                class="rail-action group"
                :class="globalSearch ? 'rail-action-active' : ''"
                @click="globalSearch = true; searchQuery = ''; $nextTick(() => $refs.globalSearchInput?.focus())"
                :aria-expanded="globalSearch"
                aria-haspopup="dialog"
                aria-label="Pencarian global"
            >
                <x-icon name="search" class="h-5 w-5" />
                <span x-show="globalSearch" x-cloak class="absolute -left-2 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full bg-[#60A5FA]"></span>
                <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-[#0F172A] px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Pencarian global</span>
            </button>
        </div>

        <div class="relative" @click.outside="notificationsOpen = false">
            <button
                type="button"
                class="rail-action group"
                :class="notificationsOpen ? 'rail-action-active' : ''"
                @click="notificationsOpen = !notificationsOpen"
                :aria-expanded="notificationsOpen"
                aria-haspopup="dialog"
                aria-label="Notifikasi"
            >
                <x-icon name="bell" class="h-5 w-5" />
                @if ($overdueCount > 0)
                    <span class="absolute right-0.5 top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#DC2626] px-1.5 text-[12px] font-bold leading-none text-white ring-2 ring-[#0B1220]">{{ $overdueCount }}</span>
                @endif
                <span x-show="notificationsOpen" x-cloak class="absolute -left-2 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full bg-[#60A5FA]"></span>
                <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-[#0F172A] px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Notifikasi</span>
            </button>

            <div
                x-show="notificationsOpen"
                x-cloak
                x-transition
                class="absolute left-[calc(100%+0.75rem)] top-0 z-50 w-[320px] overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-[0_18px_45px_rgba(15,23,42,0.18)]"
            >
                <div class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-3">
                    <div>
                        <p class="text-[14px] font-bold text-[#1E293B]">Notifikasi</p>
                        <p class="mt-0.5 text-[12.5px] font-medium text-[#475569]">Follow-up yang perlu ditindaklanjuti.</p>
                    </div>
                    <button type="button" class="icon-btn" @click="notificationsOpen = false" aria-label="Tutup notifikasi">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <div class="p-3">
                    @if ($overdueCount > 0)
                        <div class="rounded-lg border border-[#FECACA] bg-[#FEF2F2] p-3">
                            <p class="text-[13.5px] font-bold text-[#991B1B]">{{ $overdueCount }} follow-up terlambat</p>
                            <p class="mt-1 text-[12.5px] font-medium leading-5 text-[#475569]">Buka daftar follow-up untuk menindaklanjuti jadwal yang sudah lewat.</p>
                        </div>
                    @else
                        <div class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                            <p class="text-[13.5px] font-bold text-[#1E293B]">Semua follow-up terkendali</p>
                            <p class="mt-1 text-[12.5px] font-medium leading-5 text-[#475569]">Tidak ada jadwal follow-up yang terlambat saat ini.</p>
                        </div>
                    @endif
                </div>

                <a href="{{ route('clients.index', ['overdue' => 1]) }}" class="block border-t border-[#E2E8F0] px-4 py-3 text-[13px] font-semibold text-[#1D4ED8] transition hover:bg-[#EFF6FF]">
                    Lihat follow-up terlambat
                </a>
            </div>
        </div>

        <div class="relative" @click.outside="scheduleOpen = false">
            <button
                type="button"
                class="rail-action group"
                :class="scheduleOpen ? 'rail-action-active' : ''"
                @click="scheduleOpen = !scheduleOpen"
                :aria-expanded="scheduleOpen"
                aria-haspopup="dialog"
                aria-label="Jadwal"
            >
                <x-icon name="calendar" class="h-5 w-5" />
                <span x-show="scheduleOpen" x-cloak class="absolute -left-2 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full bg-[#60A5FA]"></span>
                <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-[#0F172A] px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Jadwal</span>
            </button>

            <div
                x-show="scheduleOpen"
                x-cloak
                x-transition
                class="absolute left-[calc(100%+0.75rem)] top-0 z-50 w-[320px] overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-[0_18px_45px_rgba(15,23,42,0.18)]"
            >
                <div class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-3">
                    <div>
                        <p class="text-[14px] font-bold text-[#1E293B]">Jadwal</p>
                        <p class="mt-0.5 text-[12.5px] font-medium text-[#475569]">{{ now()->translatedFormat('d F Y') }}</p>
                    </div>
                    <button type="button" class="icon-btn" @click="scheduleOpen = false" aria-label="Tutup jadwal">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <div class="p-2">
                    @forelse ($upcomingDeadlines as $project)
                        <a href="{{ route('projects.show', $project) }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition hover:bg-[#F1F5F9]">
                            <span class="flex h-10 w-10 shrink-0 flex-col items-center justify-center rounded-lg bg-[#EFF6FF] text-[#1D4ED8]">
                                <span class="text-[14px] font-bold leading-none">{{ $project->deadline->format('d') }}</span>
                                <span class="mt-0.5 text-[9px] font-bold uppercase leading-none">{{ $project->deadline->translatedFormat('M') }}</span>
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-[13.5px] font-semibold text-[#1E293B]">{{ $project->name }}</span>
                                <span class="mt-0.5 block text-[12.5px] font-medium text-[#475569]">Tenggat mendatang</span>
                            </span>
                        </a>
                    @empty
                        <p class="px-3 py-4 text-[13.5px] font-medium leading-6 text-[#475569]">Belum ada tenggat mendatang.</p>
                    @endforelse
                </div>

                <a href="{{ route('projects.index') }}" class="block border-t border-[#E2E8F0] px-4 py-3 text-[13px] font-semibold text-[#1D4ED8] transition hover:bg-[#EFF6FF]">
                    Lihat semua jadwal
                </a>
            </div>
        </div>

        <div class="relative" @click.outside="settingsOpen = false">
            <button
                type="button"
                class="rail-action group"
                :class="settingsOpen ? 'rail-action-active' : ''"
                @click="settingsOpen = !settingsOpen"
                :aria-expanded="settingsOpen"
                aria-haspopup="dialog"
                aria-label="Pengaturan"
            >
                <x-icon name="settings" class="h-5 w-5" />
                <span x-show="settingsOpen" x-cloak class="absolute -left-2 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full bg-[#60A5FA]"></span>
                <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-[#0F172A] px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Pengaturan</span>
            </button>

            <div
                x-show="settingsOpen"
                x-cloak
                x-transition
                class="absolute left-[calc(100%+0.75rem)] top-0 z-50 w-[320px] overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-[0_18px_45px_rgba(15,23,42,0.18)]"
            >
                <div class="flex items-start justify-between border-b border-[#E2E8F0] px-4 py-3">
                    <p class="text-[14px] font-bold text-[#1E293B]">Pengaturan</p>
                    <button type="button" class="icon-btn" @click="settingsOpen = false" aria-label="Tutup pengaturan">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <div class="flex items-center gap-3 border-b border-[#E2E8F0] px-4 py-3">
                    <x-avatar :user="auth()->user()" size="h-10 w-10" text="text-xs" />
                    <div class="min-w-0">
                        <p class="truncate text-[13.5px] font-bold text-[#1E293B]">{{ auth()->user()->name }}</p>
                        <p class="mt-0.5 text-[12.5px] font-medium text-[#475569]">{{ auth()->user()->employee_code }} — {{ auth()->user()->role_label }}</p>
                    </div>
                </div>

                <div class="p-2">
                    @if (auth()->user()->isDirector())
                        <a href="{{ route('users.edit', auth()->user()) }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-[13.5px] font-medium text-[#334155] transition hover:bg-[#F1F5F9]">
                            <x-icon name="key" class="h-4 w-4" />
                            Reset password saya
                        </a>
                    @endif
                    <button type="button" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-left text-[13.5px] font-medium text-[#334155] transition hover:bg-[#F1F5F9]" @click="settingsOpen = false; $dispatch('open-help')">
                        <x-icon name="help-circle" class="h-4 w-4" />
                        Bantuan &amp; panduan
                    </button>
                    <button type="button" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-left text-[13.5px] font-medium text-[#334155] transition hover:bg-[#F1F5F9]" @click="sidebarCollapsed = true; settingsOpen = false">
                        <x-icon name="chevron-left" class="h-4 w-4" />
                        Ciutkan sidebar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-auto flex w-full flex-col items-center gap-1 px-2 pb-4">
        <button
            type="button"
            class="rail-action group"
            :class="help ? 'rail-action-active' : ''"
            @click="$dispatch('open-help')"
            :aria-expanded="help"
            aria-label="Bantuan"
        >
            <x-icon name="help-circle" class="h-5 w-5" />
            <span x-show="help" x-cloak class="absolute -left-2 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full bg-[#60A5FA]"></span>
            <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-[#0F172A] px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Bantuan</span>
        </button>

        <span class="my-1 h-px w-8 bg-white/10"></span>

        <a
            href="{{ auth()->user()->isDirector() ? route('users.edit', auth()->user()) : route('dashboard') }}"
            class="group relative flex h-11 w-11 items-center justify-center rounded-full ring-2 ring-white/20 transition hover:ring-[#60A5FA] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#60A5FA]"
            title="{{ auth()->user()->name }} — {{ auth()->user()->employee_code }}"
            aria-label="Profil {{ auth()->user()->name }}"
        >
            <x-avatar :user="auth()->user()" size="h-8 w-8" text="text-[10px]" />
            <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-[#0F172A] px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">{{ auth()->user()->name }}</span>
        </a>
    </div>
</aside>
