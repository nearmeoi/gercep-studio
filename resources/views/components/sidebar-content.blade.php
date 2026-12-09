@props(['mobile' => false])

@php
    $sidebarUser = auth()->user();
    $registry = app(\App\Support\ModuleRegistry::class);
    $sidebarModule = $registry->current(request());
    $sidebarNavigation = $registry->navigation($sidebarUser, request());
    $sidebarItems = $sidebarModule
        ? $registry->sidebarItems($sidebarModule, $sidebarUser, request())
        : [];

    $navOverdueCount = \App\Models\Client::overdueFollowUp()->count();
    $navVisibleProjectIds = \App\Models\Project::query()
        ->visibleTo($sidebarUser)
        ->pluck('id');
    $navActiveProjects = \App\Models\Project::query()
        ->visibleTo($sidebarUser)
        ->where('status', \App\Models\Project::STATUS_BERJALAN)
        ->count();
    $navDocumentCount = \App\Models\ProjectDocument::query()
        ->whereIn('project_id', $navVisibleProjectIds)
        ->count();
    $navActiveUsers = $sidebarUser->isAdmin()
        ? \App\Models\User::query()->where('is_active', true)->count()
        : 0;

    $navBadges = [
        'overdue' => $navOverdueCount,
        'clients' => \App\Models\Client::query()->count(),
        'relations' => \App\Models\Relation::query()->count(),
        'referrals' => \App\Models\Client::query()->referral()->count(),
        'projects' => $navActiveProjects,
        'documents' => $navDocumentCount,
        'users' => $navActiveUsers,
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex h-full flex-col ' . ($mobile ? 'bg-surface' : 'bg-transparent')]) }}>
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-line px-4">
        <x-brand-mark class="h-9 w-9" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-[15px] font-bold leading-5 tracking-[-0.01em] text-ink">Gercep Studio</p>
            <p class="mt-0.5 truncate text-[11.5px] font-medium leading-4 text-muted">{{ $sidebarModule['label'] ?? 'Portal' }}</p>
        </div>
        @if ($mobile)
            <button type="button" class="icon-btn -mr-1 shrink-0" @click="closeMobileNav()" aria-label="Tutup menu">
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
        <div class="flex items-center gap-0.5 border-b border-line px-2 py-2">
            <button
                type="button"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-subtle transition hover:bg-surface-hover hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 min-[360px]:h-11 min-[360px]:w-11"
                @click="closeMobileNav(false); openGlobalSearch(mobileNavTrigger)"
                title="Pencarian global"
                aria-label="Pencarian global"
                aria-haspopup="dialog"
            >
                <x-icon name="search" class="h-5 w-5" />
            </button>

            <a
                href="{{ route('clients.index', ['overdue' => 1]) }}"
                class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-subtle transition hover:bg-surface-hover hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 min-[360px]:h-11 min-[360px]:w-11"
                title="Notifikasi"
                aria-label="Notifikasi: {{ $navOverdueCount }} follow-up terlambat"
                data-tour="mobile-notifications"
            >
                <x-icon name="bell" class="h-5 w-5" />
                @if ($navOverdueCount > 0)
                    <span class="absolute right-0.5 top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-danger px-1.5 text-[11px] font-bold leading-none text-white ring-2 ring-surface">{{ $navOverdueCount }}</span>
                @endif
            </a>

            <a
                href="{{ $sidebarUser->isAdmin() ? route('team.calendar') : route('projects.kanban.all') }}"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-subtle transition hover:bg-surface-hover hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 min-[360px]:h-11 min-[360px]:w-11"
                title="Jadwal"
                aria-label="Jadwal"
            >
                <x-icon name="calendar" class="h-5 w-5" />
            </a>

            <button
                type="button"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-subtle transition hover:bg-surface-hover hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 min-[360px]:h-11 min-[360px]:w-11"
                @click="openSettings($el)"
                title="Pengaturan"
                aria-label="Pengaturan"
                aria-haspopup="dialog"
            >
                <x-icon name="settings" class="h-5 w-5" />
            </button>

            <button
                type="button"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-subtle transition hover:bg-surface-hover hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 min-[360px]:h-11 min-[360px]:w-11"
                @click="mobileNav = false; $dispatch('open-help')"
                title="Bantuan"
                aria-label="Bantuan"
            >
                <x-icon name="help-circle" class="h-5 w-5" />
            </button>

            <a
                href="{{ $sidebarUser->isAdmin() ? route('users.edit', $sidebarUser) : route('portal') }}"
                class="ml-auto flex h-10 w-10 shrink-0 items-center justify-center rounded-full ring-2 ring-line transition hover:ring-brand-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 min-[360px]:h-11 min-[360px]:w-11"
                title="{{ $sidebarUser->name }} — {{ $sidebarUser->employee_code }}"
                aria-label="Profil {{ $sidebarUser->name }}"
            >
                <x-avatar :user="$sidebarUser" size="h-8 w-8" text="text-[10px]" />
            </a>
        </div>
    @endif

    <nav class="scrollbar-thin flex-1 overflow-y-auto px-4 py-5" aria-label="Navigasi utama" data-tour="app-sidebar">
        @if ($mobile)
            <a
                href="{{ route('portal') }}"
                class="sidebar-link mb-3 {{ request()->routeIs('portal') ? 'sidebar-link-active' : '' }}"
                @if (request()->routeIs('portal')) aria-current="page" @endif
                data-tour="sidebar-portal"
            >
                @if (request()->routeIs('portal'))
                    <span class="absolute left-0 top-1/2 h-5 w-[3px] -translate-y-1/2 rounded-full bg-brand-500" aria-hidden="true"></span>
                @endif
                <x-icon name="dashboard" class="h-[18px] w-[18px] shrink-0" />
                <span>Portal</span>
                <x-icon name="arrow-up-right" class="ml-auto h-3.5 w-3.5 text-faint" />
            </a>
        @endif

        <section x-show="favorites.length > 0" x-cloak class="mb-6" aria-label="Halaman favorit">
            <p class="sidebar-label">FAVORIT</p>

            <div class="mt-2 space-y-1">
                <template x-for="favorite in favorites" :key="favorite.id">
                    <div class="group relative">
                        <a
                            :href="favorite.path"
                            class="sidebar-link pr-10"
                            :class="favoriteIsActive(favorite) ? 'sidebar-link-active' : ''"
                            :aria-current="favoriteIsActive(favorite) ? 'page' : null"
                        >
                            <span
                                x-show="favoriteIsActive(favorite)"
                                x-cloak
                                class="absolute left-0 top-1/2 h-5 w-[3px] -translate-y-1/2 rounded-full bg-brand-500"
                                aria-hidden="true"
                            ></span>
                            <span class="text-faint" x-html="favoriteIcons[favorite.icon] || favoriteIcons.star"></span>
                            <span class="truncate" x-text="favorite.label"></span>
                        </a>
                        <button
                            type="button"
                            class="absolute right-2 top-1/2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-md text-faint transition hover:bg-surface-hover hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                            @click="removeFavorite(favorite)"
                            :aria-label="'Hapus ' + favorite.label + ' dari favorit'"
                            :title="'Hapus ' + favorite.label + ' dari favorit'"
                        >
                            <x-icon name="x" class="h-3 w-3" />
                        </button>
                    </div>
                </template>
            </div>
        </section>

        @if ($sidebarModule)
            <section aria-label="Navigasi modul {{ $sidebarModule['label'] }}">
                <p class="sidebar-label">{{ strtoupper($sidebarModule['label']) }}</p>

                <div class="mt-2 space-y-1">
                    @foreach ($sidebarItems as $item)
                        @php
                            $badgeKey = $item['badge'] ?? null;
                            $badgeValue = $badgeKey ? ($navBadges[$badgeKey] ?? 0) : 0;
                        @endphp
                        <a
                            href="{{ $item['url'] }}"
                            class="sidebar-link {{ $item['active'] ? 'sidebar-link-active' : '' }}"
                            @if ($item['active']) aria-current="page" @endif
                            @if (! empty($item['tour'])) data-tour="{{ $item['tour'] }}" @endif
                        >
                            @if ($item['active'])
                                <span class="absolute left-0 top-1/2 h-5 w-[3px] -translate-y-1/2 rounded-full bg-brand-500" aria-hidden="true"></span>
                            @endif
                            <x-icon :name="$item['icon']" class="h-[18px] w-[18px] shrink-0" />
                            <span>{{ $item['label'] }}</span>
                            @if ($badgeValue > 0)
                                <span class="sidebar-badge" aria-label="{{ $badgeValue }} {{ $item['badge'] }}">{{ $badgeValue }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($mobile)
            <section class="mt-6 border-t border-line pt-4" aria-label="Semua modul">
                <p class="sidebar-label">SEMUA MODUL</p>

                <div class="mt-2 space-y-1">
                    @foreach ($sidebarNavigation as $module)
                        <a
                            href="{{ $module['url'] }}"
                            class="sidebar-link {{ $module['active'] ? 'sidebar-link-active' : '' }}"
                            @if ($module['active']) aria-current="page" @endif
                        >
                            @if ($module['active'])
                                <span class="absolute left-0 top-1/2 h-5 w-[3px] -translate-y-1/2 rounded-full bg-brand-500" aria-hidden="true"></span>
                            @endif
                            <x-icon :name="$module['icon']" class="h-[18px] w-[18px] shrink-0" />
                            <span>{{ $module['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </nav>
</div>
