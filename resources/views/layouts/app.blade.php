@php
    $initialMode = request()->cookie('gs_mode') === 'dark' ? 'dark' : 'light';
    $initialTheme = $initialMode === 'dark' || request()->cookie('gs_theme') === 'purple' ? 'purple' : 'blue';
    $currentModule = app(\App\Support\ModuleRegistry::class)->current(request());

    $searchMenuGroups = auth()->check()
        ? app(\App\Services\GlobalSearchService::class)->menuGroups(auth()->user())
        : [];

    $searchIcons = collect([
        'dashboard', 'users', 'folder', 'calendar', 'user', 'user-plus', 'list', 'bell',
        'check-square', 'flag', 'refresh', 'archive', 'columns', 'wallet', 'upload', 'plus', 'search',
        'link', 'trending-up', 'home', 'target', 'building', 'clock', 'shield', 'layers', 'list-checks', 'file-text',
        'landmark', 'receipt', 'settings', 'banknote', 'repeat', 'package', 'clipboard', 'chart', 'dashboard',
    ])->mapWithKeys(fn (string $name) => [
        $name => view('components.icon', [
            'name' => $name,
            'class' => 'h-4 w-4 shrink-0 text-faint',
            'attributes' => new \Illuminate\View\ComponentAttributeBag([]),
        ])->render(),
    ])->all();

    $favoriteCurrentPath = request()->getRequestUri();
    $favoriteCurrentLabel = trim((string) \Illuminate\Support\Facades\View::getSection('title')) ?: 'Beranda';
    $favoriteCurrentIcon = match (true) {
        request()->routeIs('dashboard') => 'home',
        request()->routeIs('clients.*') => 'users',
        request()->routeIs('relations.*') => 'link',
        request()->routeIs('referrals.*') => 'trending-up',
        request()->routeIs('projects.*') => 'folder',
        request()->routeIs('tasks.*') => 'check-square',
        request()->routeIs('team.calendar') => 'calendar',
        request()->routeIs('users.create') => 'user-plus',
        request()->routeIs('users.*') => 'user',
        request()->routeIs('quotes.*') => 'file-text',
        request()->routeIs('finance.*') => 'wallet',
        default => 'star',
    };
    $navFavorites = auth()->check()
        ? auth()->user()->favorites()->get()->map(fn ($favorite) => $favorite->toPayload())->all()
        : [];
    $favoriteIcons = collect(\App\Models\UserFavorite::ICONS)->mapWithKeys(fn (string $name) => [
        $name => view('components.icon', [
            'name' => $name,
            'class' => 'h-[17px] w-[17px] shrink-0',
            'attributes' => new \Illuminate\View\ComponentAttributeBag([]),
        ])->render(),
    ])->all();
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full" data-theme="{{ $initialTheme }}" data-mode="{{ $initialMode }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Beranda') · {{ config('app.name') }}</title>
    <script>
        (function () {
            try {
                var readCookie = function (name) {
                    var match = document.cookie.split('; ').find(function (part) {
                        return part.indexOf(name + '=') === 0;
                    });

                    return match ? match.split('=')[1] : null;
                };

                var storedMode = localStorage.getItem('gs-mode');
                var storedTheme = localStorage.getItem('gs-theme');
                var cookieMode = readCookie('gs_mode');
                var cookieTheme = readCookie('gs_theme');

                var mode = storedMode === 'dark' || (storedMode !== 'light' && cookieMode === 'dark') ? 'dark' : 'light';
                var theme = mode === 'dark' || storedTheme === 'purple' || (storedTheme !== 'blue' && cookieTheme === 'purple') ? 'purple' : 'blue';

                document.documentElement.setAttribute('data-theme', theme);
                document.documentElement.setAttribute('data-mode', mode);
            } catch (error) {
                // Keep the server-rendered appearance when storage is unavailable.
            }
        })();
    </script>
    <link rel="preload" href="{{ asset('fonts/PlusJakartaSans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
</head>
<body
    class="min-h-screen bg-canvas"
    data-module="{{ $currentModule['key'] ?? 'home' }}"
    :class="mobileNav ? 'overflow-hidden' : ''"
    x-data="appShell()"
    @open-help.window="help = true"
    @tour-open-drawer.window="openMobileNav()"
    @tour-close-drawer.window="closeMobileNav(false)"
    @tour-open-settings.window="openSettings()"
    @tour-close-settings.window="closeSettings(false)"
    @tour-expand-sidebar.window="sidebarCollapsed = false"
    @keydown.window="
        if (($event.metaKey || $event.ctrlKey) && $event.key.toLowerCase() === 'k') {
            $event.preventDefault();
            openGlobalSearch();
        }
    "
    @keydown.escape.window="
        if (globalSearch) closeGlobalSearch();
        else if (settingsOpen) closeSettings();
        else if (mobileNav) closeMobileNav();
        notificationsOpen = false;
        scheduleOpen = false;
    "
>
    <x-app-rail />
    <x-app-sidebar />
    <x-global-search />
    <x-settings-sheet />

    <div
        class="app-main-wrap min-h-screen transition-[padding-left] duration-200 lg:pl-[var(--sidebar-offset)]"
        style="--sidebar-offset: 328px"
        :style="`--sidebar-offset: ${sidebarCollapsed ? '64px' : '328px'}`"
    >
        <x-topbar />

        <main class="app-main mx-auto w-full max-w-[1400px] px-4 py-6 sm:px-6 lg:px-8 lg:py-7">
            @yield('content')
        </main>
    </div>

    <x-toast />
    <x-celebrate />

    <div
        x-show="favoriteToast"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="pointer-events-none fixed inset-x-0 top-4 z-[100] flex justify-center px-4 no-print sm:inset-x-auto sm:right-5 sm:justify-end"
        role="status"
        aria-live="polite"
    >
        <div class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-xl border border-line bg-white p-3.5 shadow-pop">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-surface-muted text-amber-500">
                <x-icon name="star" class="h-4 w-4 fill-current" />
            </span>
            <p class="pt-0.5 text-[12.5px] font-medium leading-5 text-ink" x-text="favoriteToast"></p>
        </div>
    </div>

    @auth
        <x-tutorial />
    @endauth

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
                    <x-icon name="book-open" class="h-5 w-5 shrink-0 text-faint" />
                    <div>
                        <h2 id="help-title" class="text-base font-semibold text-ink">Panduan singkat</h2>
                        <p class="text-xs text-muted">Dari lead sampai proyek selesai.</p>
                    </div>
                </div>
                <button type="button" class="icon-btn" @click="help = false" aria-label="Tutup panduan">
                    <x-icon name="x" class="h-4 w-4" />
                </button>
            </div>

            <div class="mt-5 space-y-3">
                <div class="rounded-xl border border-line p-3.5">
                    <p class="flex items-center gap-2 text-[12.5px] font-semibold text-ink"><x-icon name="users" class="h-4 w-4 text-faint" /> Client Tracker</p>
                    <p class="mt-1 text-[12px] leading-5 text-muted">Catat lead, ubah status pipeline, dan simpan follow-up. Tanggal follow-up berikutnya otomatis masuk ke pengingat di Beranda.</p>
                </div>
                <div class="rounded-xl border border-line p-3.5">
                    <p class="flex items-center gap-2 text-[12.5px] font-semibold text-ink"><x-icon name="folder" class="h-4 w-4 text-faint" /> Project Management</p>
                    <p class="mt-1 text-[12px] leading-5 text-muted">Tugas dikelompokkan per fase. Progres proyek dihitung otomatis dari jumlah tugas yang berstatus Done. Laporan mingguan juga dibuat otomatis.</p>
                </div>
                <div class="rounded-xl border border-line p-3.5">
                    <p class="flex items-center gap-2 text-[12.5px] font-semibold text-ink"><x-icon name="link" class="h-4 w-4 text-faint" /> Relasi &amp; Referral</p>
                    <p class="mt-1 text-[12px] leading-5 text-muted">Simpan jaringan kontak, catat interaksi, dan pantau pipeline referral. Komisi dihitung otomatis dari nilai kontrak tiap proyek.</p>
                </div>
                <div class="rounded-xl border border-line p-3.5">
                    <p class="flex items-center gap-2 text-[12.5px] font-semibold text-ink"><x-icon name="globe" class="h-4 w-4 text-faint" /> Tautan publik</p>
                    <p class="mt-1 text-[12px] leading-5 text-muted">Aktifkan tautan publik dari halaman proyek. Klien hanya melihat progres, tahap, daftar tugas, dan laporan mingguan — tanpa data internal.</p>
                </div>
                <div class="rounded-xl border border-line bg-[#FAFBFC] p-3.5">
                    <p class="flex items-center gap-2 text-[12.5px] font-semibold text-ink"><x-icon name="lock" class="h-4 w-4 text-faint" /> Akses</p>
                    <p class="mt-1 text-[12px] leading-5 text-muted">Staff dapat membuat dan mengubah klien, proyek, dan tugas. Superadmin dan Direktur/Admin dapat mengelola pengguna; hanya Superadmin yang dapat mengelola akun Superadmin.</p>
                </div>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="button" class="btn-primary" @click="help = false">Mengerti</button>
            </div>
        </div>
    </div>

    <script>
        window.appShell = function () {
            return {
                mobileNav: false,
                quickCreate: false,
                userMenu: false,
                help: false,
                sidebarCollapsed: false,
                globalSearch: false,
                searchQuery: '',
                searchEndpoint: @js(route('search')),
                searchDefaultGroups: @js($searchMenuGroups),
                searchGroups: @js($searchMenuGroups),
                searchIcons: @js($searchIcons),
                searchLoading: false,
                searchError: false,
                searchTimer: null,
                searchAbort: null,
                searchRequestId: 0,
                favorites: @js($navFavorites),
                favoriteIcons: @js($favoriteIcons),
                favoriteCurrentPath: @js($favoriteCurrentPath),
                favoriteCurrentLabel: @js($favoriteCurrentLabel),
                favoriteCurrentIcon: @js($favoriteCurrentIcon),
                favoriteEndpoint: @js(route('favorites.toggle')),
                favoriteBusy: false,
                favoriteToast: '',
                favoriteToastTimer: null,
                notificationsOpen: false,
                scheduleOpen: false,
                settingsOpen: false,
                mobileNavTrigger: null,
                globalSearchTrigger: null,
                settingsTrigger: null,
                theme: document.documentElement.getAttribute('data-theme') === 'purple' ? 'purple' : 'blue',
                mode: document.documentElement.getAttribute('data-mode') === 'dark' ? 'dark' : 'light',
                celebrations: true,

                toggleCelebrations() {
                    this.celebrations = !this.celebrations;

                    try {
                        localStorage.setItem('gs-celebrate', this.celebrations ? 'on' : 'off');
                    } catch (error) {
                        // Pilihan tetap berlaku sampai halaman ditutup.
                    }
                },

                init() {
                    try {
                        this.celebrations = localStorage.getItem('gs-celebrate') !== 'off';
                    } catch (error) {
                        this.celebrations = true;
                    }

                    this.applyAppearance(this.theme, this.mode, false);

                    window.addEventListener('storage', (event) => {
                        if (event.key !== 'gs-theme' && event.key !== 'gs-mode') {
                            return;
                        }

                        let theme = this.theme;
                        let mode = this.mode;

                        try {
                            theme = localStorage.getItem('gs-theme') || theme;
                            mode = localStorage.getItem('gs-mode') || mode;
                        } catch (error) {
                            return;
                        }

                        this.applyAppearance(theme, mode, false);
                    });

                    window.addEventListener('resize', () => {
                        if (this.notificationsOpen) {
                            this.positionRailPanel(this.$refs.notificationsPanel, this.$refs.notificationsButton);
                        }

                        if (this.scheduleOpen) {
                            this.positionRailPanel(this.$refs.calendarPanel, this.$refs.calendarButton);
                        }

                        if (this.settingsOpen && this.$refs.settingsPanel?.getClientRects().length) {
                            this.positionRailPanel(this.$refs.settingsPanel, this.$refs.settingsButton);
                        }
                    });

                    this.$watch('searchQuery', (value) => this.queueSearch(value));
                },

                applyAppearance(theme, mode, persist = true) {
                    mode = mode === 'dark' ? 'dark' : 'light';
                    theme = mode === 'dark' || theme === 'purple' ? 'purple' : 'blue';

                    this.theme = theme;
                    this.mode = mode;

                    document.documentElement.setAttribute('data-theme', theme);
                    document.documentElement.setAttribute('data-mode', mode);

                    if (!persist) {
                        return;
                    }

                    try {
                        localStorage.setItem('gs-theme', theme);
                        localStorage.setItem('gs-mode', mode);
                    } catch (error) {
                        // Preferences still apply for this page when storage is unavailable.
                    }

                    const maxAge = 60 * 60 * 24 * 365;
                    const secure = location.protocol === 'https:' ? ';secure' : '';
                    document.cookie = `gs_theme=${theme};path=/;max-age=${maxAge};samesite=lax${secure}`;
                    document.cookie = `gs_mode=${mode};path=/;max-age=${maxAge};samesite=lax${secure}`;
                },

                setTheme(theme) {
                    this.applyAppearance(theme, theme === 'blue' ? 'light' : this.mode);
                },

                setMode(mode) {
                    this.applyAppearance(this.theme, mode);
                },

                toggleDark() {
                    this.setMode(this.mode === 'dark' ? 'light' : 'dark');
                },

                openMobileNav(trigger = null) {
                    this.mobileNavTrigger = trigger || document.activeElement;
                    this.mobileNav = true;

                    this.$nextTick(() => {
                        const panel = this.$refs.mobileNavPanel;
                        const first = panel ? this.focusable(panel)[0] : null;

                        (first || panel)?.focus?.();
                    });
                },

                closeMobileNav(restoreFocus = true) {
                    this.mobileNav = false;

                    if (restoreFocus) {
                        this.$nextTick(() => this.mobileNavTrigger?.focus?.());
                    }
                },

                openGlobalSearch(trigger = null) {
                    this.globalSearchTrigger = trigger || document.activeElement;
                    this.help = false;
                    this.settingsOpen = false;
                    this.mobileNav = false;
                    this.quickCreate = false;
                    this.userMenu = false;
                    this.notificationsOpen = false;
                    this.scheduleOpen = false;
                    clearTimeout(this.searchTimer);
                    this.searchAbort?.abort();
                    this.searchRequestId++;
                    this.searchQuery = '';
                    this.searchGroups = this.searchDefaultGroups;
                    this.searchLoading = false;
                    this.searchError = false;
                    this.globalSearch = true;

                    this.$nextTick(() => this.$refs.globalSearchInput?.focus());
                },

                closeGlobalSearch(restoreFocus = true) {
                    this.globalSearch = false;
                    clearTimeout(this.searchTimer);
                    this.searchAbort?.abort();
                    this.searchLoading = false;

                    if (restoreFocus) {
                        this.$nextTick(() => this.globalSearchTrigger?.focus?.());
                    }
                },

                queueSearch(value) {
                    const term = value.trim();

                    clearTimeout(this.searchTimer);
                    this.searchAbort?.abort();

                    if (term === '') {
                        this.searchRequestId++;
                        this.searchGroups = this.searchDefaultGroups;
                        this.searchLoading = false;
                        this.searchError = false;

                        return;
                    }

                    this.searchLoading = true;
                    this.searchError = false;

                    const requestId = ++this.searchRequestId;
                    this.searchTimer = setTimeout(() => this.fetchSearch(term, requestId), 180);
                },

                async fetchSearch(term, requestId) {
                    this.searchAbort = new AbortController();

                    try {
                        const response = await fetch(`${this.searchEndpoint}?q=${encodeURIComponent(term)}`, {
                            headers: { Accept: 'application/json' },
                            signal: this.searchAbort.signal,
                        });

                        if (!response.ok) {
                            throw new Error('Pencarian gagal.');
                        }

                        const payload = await response.json();

                        if (requestId !== this.searchRequestId || this.searchQuery.trim() !== term) {
                            return;
                        }

                        this.searchGroups = Array.isArray(payload.groups) ? payload.groups : [];
                        this.searchLoading = false;
                    } catch (error) {
                        if (error.name === 'AbortError' || requestId !== this.searchRequestId) {
                            return;
                        }

                        this.searchGroups = [];
                        this.searchError = true;
                        this.searchLoading = false;
                    }
                },

                openFirstSearchResult() {
                    if (this.searchLoading || this.searchQuery.trim() === '') {
                        return;
                    }

                    this.$refs.searchResults?.querySelector('[data-search-result]')?.click();
                },

                searchResultCount() {
                    return this.searchGroups.reduce((total, group) => total + (group.items?.length ?? 0), 0);
                },

                searchAnnouncement() {
                    if (this.searchLoading) {
                        return 'Mencari...';
                    }

                    if (this.searchError) {
                        return 'Pencarian gagal.';
                    }

                    if (this.searchQuery.trim() === '') {
                        return `${this.searchResultCount()} menu tersedia.`;
                    }

                    return `${this.searchResultCount()} hasil ditemukan.`;
                },

                isFavorited() {
                    return this.favorites.some((favorite) => favorite.path === this.favoriteCurrentPath);
                },

                favoriteIsActive(favorite) {
                    return favorite.path === this.favoriteCurrentPath;
                },

                showFavoriteToast(message) {
                    clearTimeout(this.favoriteToastTimer);
                    this.favoriteToast = message;
                    this.favoriteToastTimer = setTimeout(() => {
                        this.favoriteToast = '';
                    }, 4000);
                },

                async sendFavoriteRequest(url, method = 'POST', body = null) {
                    const response = await fetch(url, {
                        method,
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        },
                        body: body === null ? undefined : JSON.stringify(body),
                    });

                    const payload = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        throw new Error(payload.message || 'Favorit gagal diperbarui.');
                    }

                    this.favorites = Array.isArray(payload.favorites) ? payload.favorites : [];

                    return payload;
                },

                async toggleFavorite() {
                    if (this.favoriteBusy) {
                        return;
                    }

                    this.favoriteBusy = true;

                    try {
                        const payload = await this.sendFavoriteRequest(this.favoriteEndpoint, 'POST', {
                            path: this.favoriteCurrentPath,
                            label: this.favoriteCurrentLabel,
                            icon: this.favoriteCurrentIcon,
                        });

                        this.showFavoriteToast(
                            payload.favorited
                                ? `"${this.favoriteCurrentLabel}" ditambahkan ke favorit.`
                                : `"${this.favoriteCurrentLabel}" dihapus dari favorit.`
                        );
                    } catch (error) {
                        this.showFavoriteToast(error.message);
                    } finally {
                        this.favoriteBusy = false;
                    }
                },

                async removeFavorite(favorite) {
                    if (this.favoriteBusy) {
                        return;
                    }

                    this.favoriteBusy = true;

                    try {
                        await this.sendFavoriteRequest(favorite.deleteUrl, 'DELETE');
                        this.showFavoriteToast(`"${favorite.label}" dihapus dari favorit.`);
                    } catch (error) {
                        this.showFavoriteToast(error.message);
                    } finally {
                        this.favoriteBusy = false;
                    }
                },

                positionRailPanel(panel, trigger) {
                    if (!panel || !trigger) {
                        return;
                    }

                    // On the very first open Alpine may not have switched x-show on yet.
                    // Force a measurable box without flashing it, then keep the panel
                    // anchored to its trigger and clamped inside the viewport.
                    const hidden = panel.getClientRects().length === 0;

                    if (hidden) {
                        panel.style.visibility = 'hidden';
                        panel.style.display = 'block';
                    }

                    const padding = 16;
                    const viewport = window.innerHeight;
                    const triggerRect = trigger.getBoundingClientRect();
                    const panelRect = panel.parentElement.getBoundingClientRect();

                    panel.style.top = 'auto';
                    panel.style.bottom = 'auto';
                    panel.style.maxHeight = 'none';
                    panel.style.overflowY = '';

                    const naturalHeight = panel.offsetHeight;
                    const available = viewport - padding * 2;
                    const height = Math.min(naturalHeight, available);

                    if (naturalHeight > available) {
                        panel.style.maxHeight = `${available}px`;
                        panel.style.overflowY = 'auto';
                    } else {
                        panel.style.maxHeight = '';
                    }

                    const top = Math.max(padding, Math.min(triggerRect.top, viewport - height - padding));
                    panel.style.top = `${top - panelRect.top}px`;

                    if (hidden) {
                        panel.style.visibility = '';
                        panel.style.display = '';
                    }
                },

                openSettings(trigger = null) {
                    this.settingsTrigger = trigger || document.activeElement;
                    this.settingsOpen = true;

                    this.$nextTick(() => {
                        const mobilePanel = this.$refs.mobileSettingsPanel;

                        if (!mobilePanel || mobilePanel.getClientRects().length === 0) {
                            return;
                        }

                        const first = this.focusable(mobilePanel)[0];

                        (first || mobilePanel)?.focus?.();
                    });
                },

                closeSettings(restoreFocus = true) {
                    this.settingsOpen = false;

                    if (restoreFocus) {
                        this.$nextTick(() => this.settingsTrigger?.focus?.());
                    }
                },

                focusable(container) {
                    return Array.from(container.querySelectorAll(
                        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
                    )).filter((element) => element.getClientRects().length > 0);
                },

                trapFocus(event, ref) {
                    const panel = this.$refs[ref];

                    if (!panel) {
                        return;
                    }

                    const items = this.focusable(panel);

                    if (items.length === 0) {
                        event.preventDefault();

                        return;
                    }

                    const first = items[0];
                    const last = items[items.length - 1];
                    const active = document.activeElement;

                    if (event.shiftKey && (active === first || !panel.contains(active))) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && (active === last || !panel.contains(active))) {
                        event.preventDefault();
                        first.focus();
                    }
                },
            };
        };
    </script>

    @stack('scripts')
</body>
</html>
