@php
    $railUser = auth()->user();
    $attention = app(\App\Services\AttentionService::class)->for($railUser);
    $railModules = app(\App\Support\ModuleRegistry::class)->navigation($railUser, request());

    $upcomingDeadlines = \App\Models\Project::query()
        ->when($railUser, fn ($query) => $query->visibleTo($railUser))
        ->notArchived()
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
        ->notArchived()
        ->whereNotNull('deadline')
        ->whereBetween('deadline', [$monthStart->toDateString(), $monthStart->copy()->endOfMonth()->toDateString()])
        ->get(['deadline'])
        ->pluck('deadline')
        ->map(fn ($date) => (int) $date->day)
        ->unique();
@endphp

<aside class="app-rail fixed inset-y-0 left-0 z-40 hidden w-16 flex-col items-center lg:flex" data-tour="app-rail">
    <a
        href="{{ route('dashboard') }}"
        class="flex h-16 w-full shrink-0 items-center justify-center border-b border-white/10"
        title="Gercep Studio — Beranda"
        aria-label="Gercep Studio — Beranda"
    >
        <x-brand-mark class="h-9 w-9" tone="white" />
    </a>

    <nav class="flex w-full flex-col items-center gap-1 px-1 py-3" aria-label="Modul" data-tour="rail-modules">
        @foreach ($railModules as $module)
            <a
                href="{{ $module['url'] }}"
                class="rail-module {{ $module['active'] ? 'rail-module-active' : '' }}"
                data-module="{{ $module['key'] }}"
                title="{{ $module['description'] }}"
                aria-label="Modul {{ $module['label'] }}"
                @if ($module['active']) aria-current="true" @endif
            >
                <x-icon :name="$module['icon']" class="h-5 w-5" />
                <span>{{ $module['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="mt-auto flex w-full flex-col items-center gap-1 border-t border-white/10 px-2 py-2">
        <div class="relative" @click.outside="notificationsOpen = false">
            <button
                type="button"
                class="rail-action group"
                x-ref="notificationsButton"
                :class="notificationsOpen ? 'rail-action-active' : ''"
                @click="notificationsOpen = !notificationsOpen; scheduleOpen = false"
                :aria-expanded="notificationsOpen"
                aria-haspopup="dialog"
                aria-label="Notifikasi{{ $attention['total'] > 0 ? ', '.$attention['total'].' perlu ditindaklanjuti' : '' }}"
                data-tour="notifications"
            >
                <x-icon name="bell" class="h-5 w-5" />
                @if ($attention['total'] > 0)
                    <span class="absolute right-0.5 top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-danger px-1.5 text-xs font-bold leading-none text-white ring-2 ring-white/20">{{ $attention['total'] > 99 ? '99+' : $attention['total'] }}</span>
                @endif
                <span x-show="notificationsOpen" x-cloak class="rail-indicator absolute -left-2 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r-full"></span>
                <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-navy-950 px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">Notifikasi</span>
            </button>

            <div
                x-ref="notificationsPanel"
                x-show="notificationsOpen"
                x-effect="notificationsOpen && positionRailPanel($refs.notificationsPanel, $refs.notificationsButton)"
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
                    @foreach ($attention['tasks'] as $task)
                        <a href="{{ $task['url'] }}" class="notif-item">
                            <div class="notif-content">
                                <div class="notif-row">
                                    <p class="notif-title">{{ $task['label'] }}</p>
                                    <span class="notif-time">{{ $task['count'] }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                    @foreach ($attention['revisions'] as $revision)
                        <a href="{{ route('projects.show', $revision->project_id) }}#revisi" class="notif-item">
                            <div class="notif-content">
                                <div class="notif-row">
                                    <p class="notif-title">Revisi baru dari klien</p>
                                    <span class="notif-time">{{ $revision->submitted_at?->diffForHumans(short: true) }}</span>
                                </div>
                                <p class="notif-desc">{{ $revision->project?->name }} · {{ $revision->title }}</p>
                            </div>
                        </a>
                    @endforeach
                    @foreach ($attention['overdue'] as $client)
                        <a href="{{ route('clients.show', $client) }}" class="notif-item">
                            <div class="notif-content">
                                <div class="notif-row">
                                    <p class="notif-title">Follow-up terlambat</p>
                                    <span class="notif-time">{{ (int) $client->next_follow_up_date->diffInDays(today()) }} hari</span>
                                </div>
                                <p class="notif-desc">{{ $client->name }} · {{ $client->company ?: 'Tanpa perusahaan' }}</p>
                            </div>
                        </a>
                    @endforeach
                    @if ($attention['total'] === 0)
                        <div class="notif-item">
                            <div class="notif-content">
                                <p class="notif-title">Semua beres!</p>
                                <p class="notif-desc">Tidak ada yang menunggu tindakan Anda.</p>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="notif-foot">
                    <a href="{{ route('dashboard') }}#perhatian" class="notif-mark">
                        Lihat di Beranda
                    </a>
                </div>
            </div>
        </div>

        <div class="relative" @click.outside="scheduleOpen = false">
            <button
                type="button"
                class="rail-action group"
                x-ref="calendarButton"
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
                x-ref="calendarPanel"
                x-show="scheduleOpen"
                x-effect="scheduleOpen && positionRailPanel($refs.calendarPanel, $refs.calendarButton)"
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
                x-ref="settingsButton"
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
                x-ref="settingsPanel"
                x-show="settingsOpen"
                x-effect="settingsOpen && positionRailPanel($refs.settingsPanel, $refs.settingsButton)"
                x-cloak
                x-transition
                class="notif-panel settings-panel scrollbar-thin"
            >
                <x-settings-panel />
            </div>
        </div>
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

        <a
            href="{{ route('profile.show') }}"
            class="group relative flex h-10 w-10 items-center justify-center rounded-full ring-2 ring-white/25 transition hover:ring-white/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70"
            title="{{ auth()->user()->name }} — {{ auth()->user()->employee_code }}"
            aria-label="Profil {{ auth()->user()->name }}"
        >
            <x-avatar :user="auth()->user()" size="h-8 w-8" text="text-[10px]" />
            <span class="pointer-events-none absolute left-[calc(100%+0.65rem)] top-1/2 z-10 -translate-y-1/2 whitespace-nowrap rounded-md bg-navy-950 px-2.5 py-1.5 text-[12px] font-semibold text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">{{ auth()->user()->name }}</span>
        </a>
    </div>
</aside>
