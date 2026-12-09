@php
    $overdueCount = \App\Models\Client::overdueFollowUp()->count();

    $overdueClients = \App\Models\Client::overdueFollowUp()
        ->orderBy('next_follow_up_date')
        ->limit(3)
        ->get(['id', 'name', 'company', 'next_follow_up_date']);

    $railNavigation = auth()->check()
        ? app(\App\Support\ModuleRegistry::class)->navigation(auth()->user(), request())
        : [];
    $railActive = collect($railNavigation)->firstWhere('active', true);

    $railUser = auth()->user();

    $upcomingDeadlines = \App\Models\Project::query()
        ->when($railUser, fn ($query) => $query->visibleTo($railUser))
        ->whereNotNull('deadline')
        ->whereDate('deadline', '>=', today())
        ->orderBy('deadline')
        ->limit(3)
        ->get(['id', 'name', 'deadline']);

    $today = today();
    $monthStart = $today->copy()->startOfMonth();
    $daysInMonth = $today->daysInMonth;
    $leadingBlanks = $monthStart->dayOfWeekIso - 1;
    $trailingBlanks = max(0, 42 - $leadingBlanks - $daysInMonth);

    $deadlineDays = \App\Models\Project::query()
        ->when($railUser, fn ($query) => $query->visibleTo($railUser))
        ->whereNotNull('deadline')
        ->whereBetween('deadline', [$monthStart->toDateString(), $monthStart->copy()->endOfMonth()->toDateString()])
        ->get(['deadline'])
        ->pluck('deadline')
        ->map(fn ($date) => (int) $date->day)
        ->unique();
@endphp

<aside class="app-rail fixed inset-y-0 left-0 z-40 hidden w-16 flex-col items-center lg:flex" data-tour="app-rail">
    <a
        href="{{ route('portal') }}"
        class="flex h-16 w-full shrink-0 flex-col items-center justify-center gap-1 border-b border-white/10"
        title="Gercep Studio — Portal"
        aria-label="Gercep Studio — Portal"
        data-tour="rail-portal"
    >
        <x-brand-mark class="h-9 w-9" tone="white" />
        @if (auth()->user()->isAdmin())
            <span class="text-[9px] font-bold uppercase leading-none tracking-[0.12em] text-white/75">Admin</span>
        @endif
    </a>

    <div class="scrollbar-none flex w-full flex-col items-center gap-1 px-2 py-3">
        <div class="relative">
            <a
                href="{{ route('portal') }}"
                class="rail-action group {{ request()->routeIs('portal') ? 'rail-action-active' : '' }}"
                title="Portal modul"
                aria-label="Portal modul"
                @if (request()->routeIs('portal')) aria-current="page" @endif
            >
                <x-icon name="dashboard" class="h-5 w-5" />
                <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-navy-950 px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Portal</span>
            </a>
        </div>

        <span class="my-0.5 h-px w-8 bg-white/10"></span>

        @foreach ($railNavigation as $railModule)
            <div class="relative">
                <a
                    href="{{ $railModule['url'] }}"
                    class="rail-action group {{ $railModule['active'] ? 'rail-action-active' : '' }}"
                    title="{{ $railModule['label'] }}"
                    aria-label="Modul {{ $railModule['label'] }}"
                    @if ($railModule['active']) aria-current="page" @endif
                >
                    <x-icon :name="$railModule['icon']" class="h-5 w-5" />
                    <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-navy-950 px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">{{ $railModule['label'] }}</span>
                </a>
            </div>
        @endforeach
    </div>

    <div class="flex w-full flex-col items-center gap-1.5 border-t border-white/10 px-2 py-3">
        <div class="relative">
            <button
                type="button"
                class="rail-action group"
                :class="globalSearch ? 'rail-action-active' : ''"
                @click="openGlobalSearch($el)"
                :aria-expanded="globalSearch"
                aria-haspopup="dialog"
                aria-label="Pencarian global"
            >
                <x-icon name="search" class="h-5 w-5" />
                <span x-show="globalSearch" x-cloak class="rail-indicator absolute -left-2 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full"></span>
                <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-navy-950 px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Pencarian global</span>
            </button>
        </div>

        <div class="relative" @click.outside="notificationsOpen = false">
            <button
                type="button"
                class="rail-action group"
                :class="notificationsOpen ? 'rail-action-active' : ''"
                @click="notificationsOpen = !notificationsOpen; scheduleOpen = false"
                :aria-expanded="notificationsOpen"
                aria-haspopup="dialog"
                aria-label="Notifikasi{{ $overdueCount > 0 ? ', '.$overdueCount.' follow-up terlambat' : '' }}"
                data-tour="notifications"
            >
                <x-icon name="bell" class="h-5 w-5" />
                @if ($overdueCount > 0)
                    <span class="absolute right-0.5 top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-danger px-1.5 text-[11px] font-bold leading-none text-white ring-2 ring-white/20">{{ $overdueCount }}</span>
                @endif
                <span x-show="notificationsOpen" x-cloak class="rail-indicator absolute -left-2 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full"></span>
                <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-navy-950 px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Notifikasi</span>
            </button>

            <div
                x-show="notificationsOpen"
                x-cloak
                x-transition
                role="dialog"
                aria-label="Notifikasi"
                class="notif-panel"
            >
                <div class="notif-head">
                    <p class="notif-head-title">Notifikasi</p>
                    <button type="button" class="notif-close" @click="notificationsOpen = false" aria-label="Tutup notifikasi">
                        <x-icon name="x" class="h-3.5 w-3.5" />
                    </button>
                </div>

                <div class="notif-body">
                    @forelse ($overdueClients as $client)
                        @php $lateDays = (int) $client->next_follow_up_date->diffInDays(today()); @endphp
                        <a href="{{ route('clients.show', $client) }}" class="notif-item">
                            <div class="notif-content">
                                <div class="notif-row">
                                    <p class="notif-title">Follow-up terlambat</p>
                                    <span class="notif-time">{{ $lateDays }}h</span>
                                </div>
                                <p class="notif-desc">{{ $client->name }} · {{ $client->company ?: 'Tanpa perusahaan' }}</p>
                            </div>
                        </a>
                    @empty
                        <div class="notif-item">
                            <div class="notif-content">
                                <div class="notif-row">
                                    <p class="notif-title">Semua follow-up terkendali</p>
                                </div>
                                <p class="notif-desc">Tidak ada jadwal follow-up yang terlambat saat ini.</p>
                            </div>
                        </div>
                    @endforelse
                </div>

                <div class="notif-foot">
                    <a href="{{ route('clients.index', ['overdue' => 1]) }}" class="notif-mark">
                        Lihat semua follow-up
                    </a>
                </div>
            </div>
        </div>

        <div class="relative" @click.outside="scheduleOpen = false">
            <button
                type="button"
                class="rail-action group"
                :class="scheduleOpen ? 'rail-action-active' : ''"
                @click="scheduleOpen = !scheduleOpen; notificationsOpen = false"
                :aria-expanded="scheduleOpen"
                aria-haspopup="dialog"
                aria-label="Kalender"
            >
                <x-icon name="calendar" class="h-5 w-5" />
                <span x-show="scheduleOpen" x-cloak class="rail-indicator absolute -left-2 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full"></span>
                <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-navy-950 px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Kalender</span>
            </button>

            <div
                x-show="scheduleOpen"
                x-cloak
                x-transition
                role="dialog"
                aria-label="Kalender"
                class="notif-panel cal-panel"
            >
                <div class="notif-head">
                    <p class="notif-head-title">Kalender</p>
                    <button type="button" class="notif-close" @click="scheduleOpen = false" aria-label="Tutup kalender">
                        <x-icon name="x" class="h-3.5 w-3.5" />
                    </button>
                </div>

                <div class="cal-body">
                    <div class="cal-month-row">
                        <p class="cal-month">{{ $today->translatedFormat('F Y') }}</p>
                    </div>

                    <div class="cal-grid" role="group" aria-label="Kalender {{ $today->translatedFormat('F Y') }}">
                        <span class="cal-dow">Sen</span>
                        <span class="cal-dow">Sel</span>
                        <span class="cal-dow">Rab</span>
                        <span class="cal-dow">Kam</span>
                        <span class="cal-dow">Jum</span>
                        <span class="cal-dow">Sab</span>
                        <span class="cal-dow">Min</span>

                        @for ($i = 0; $i < $leadingBlanks; $i++)
                            <span class="cal-day"></span>
                        @endfor

                        @for ($day = 1; $day <= $daysInMonth; $day++)
                            <span
                                class="cal-day {{ $day === $today->day ? 'cal-day-today' : '' }} {{ $deadlineDays->contains($day) ? 'cal-day-has' : '' }}"
                                @if ($day === $today->day) aria-current="date" @endif
                            >{{ $day }}</span>
                        @endfor

                        @for ($i = 0; $i < $trailingBlanks; $i++)
                            <span class="cal-day"></span>
                        @endfor
                    </div>

                    <div class="cal-agenda">
                        <p class="cal-agenda-label">Tenggat mendatang</p>

                        @forelse ($upcomingDeadlines as $project)
                            <a href="{{ route('projects.show', $project) }}" class="cal-event">
                                <span class="cal-event-time">{{ $project->deadline->translatedFormat('d M') }}</span>
                                <div class="cal-event-body">
                                    <p class="cal-event-title">{{ $project->name }}</p>
                                    <p class="cal-event-desc">Tenggat proyek</p>
                                </div>
                            </a>
                        @empty
                            <p class="px-1 py-2 text-[12px] font-medium text-muted">Belum ada tenggat mendatang.</p>
                        @endforelse
                    </div>
                </div>

                <div class="notif-foot">
                    <a href="{{ route('projects.index') }}" class="notif-mark">
                        Lihat semua jadwal
                    </a>
                </div>
            </div>
        </div>

        <div class="relative" @click.outside="if (window.innerWidth >= 1024) settingsOpen = false">
            <button
                type="button"
                class="rail-action group"
                :class="settingsOpen ? 'rail-action-active' : ''"
                @click="settingsOpen ? closeSettings() : openSettings($el)"
                :aria-expanded="settingsOpen"
                aria-haspopup="dialog"
                aria-label="Pengaturan"
                data-tour="settings"
            >
                <x-icon name="settings" class="h-5 w-5" />
                <span x-show="settingsOpen" x-cloak class="rail-indicator absolute -left-2 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full"></span>
                <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-navy-950 px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Pengaturan</span>
            </button>

            <div
                x-show="settingsOpen"
                x-cloak
                x-transition
                class="notif-panel settings-panel scrollbar-thin"
            >
                <x-settings-panel />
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
            <span x-show="help" x-cloak class="rail-indicator absolute -left-2 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full"></span>
            <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-navy-950 px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Bantuan</span>
        </button>

        <span class="my-1 h-px w-8 bg-white/10"></span>

        <a
            href="{{ auth()->user()->isAdmin() ? route('users.edit', auth()->user()) : route('portal') }}"
            class="group relative flex h-10 w-10 items-center justify-center rounded-full ring-2 ring-white/25 transition hover:ring-white/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70"
            title="{{ auth()->user()->name }} — {{ auth()->user()->employee_code }}"
            aria-label="Profil {{ auth()->user()->name }}"
        >
            <x-avatar :user="auth()->user()" size="h-8 w-8" text="text-[10px]" />
            <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-navy-950 px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">{{ auth()->user()->name }}</span>
        </a>
    </div>
</aside>
