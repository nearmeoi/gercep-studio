@props(['portal' => false])

<header class="app-topbar sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-surface/95 px-4 backdrop-blur sm:px-6 lg:px-8">
    @if ($portal)
        <a href="{{ route('portal') }}" class="flex min-w-0 items-center gap-2.5" aria-label="Gercep Studio — Portal">
            <x-brand-mark class="h-8 w-8 shrink-0" />
            <span class="hidden truncate text-[13px] font-bold text-ink sm:inline">Gercep Studio</span>
        </a>
        <span class="hidden text-faint sm:inline">/</span>
        <span class="hidden text-xs font-medium text-muted sm:inline">Portal</span>

        <form
            method="GET"
            action="{{ route('portal') }}"
            role="search"
            data-tour="portal-search"
            x-data="{ q: @js((string) request()->query('q', '')) }"
            @portal-search-reset.window="q = ''"
            class="ml-1 flex min-w-0 max-w-sm flex-1 items-center sm:ml-3"
        >
            <label for="portal-search" class="flex min-w-0 flex-1 items-center gap-2 rounded-xl border border-line bg-surface-muted px-3 py-1.5 transition focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-100">
                <x-icon name="search" class="h-3.5 w-3.5 shrink-0 text-faint" />
                <span class="sr-only">Cari modul</span>
                <input
                    id="portal-search"
                    type="search"
                    name="q"
                    x-model="q"
                    @input="$dispatch('portal-search', q)"
                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[12.5px] text-ink outline-none placeholder:text-faint focus:ring-0"
                    placeholder="Cari"
                    autocomplete="off"
                >
            </label>
        </form>
    @else
        <button
            type="button"
            class="icon-btn -ml-1 lg:hidden"
            @click="openMobileNav($el)"
            :aria-expanded="mobileNav"
            aria-controls="mobile-nav-drawer"
            aria-label="Buka menu"
            data-tour="mobile-menu"
        >
            <x-icon name="menu" class="h-5 w-5" />
        </button>

        <button
            type="button"
            class="icon-btn -ml-1 hidden"
            :class="sidebarCollapsed ? 'lg:inline-flex' : 'lg:hidden'"
            @click="sidebarCollapsed = false"
            title="Buka sidebar"
            aria-label="Buka sidebar"
        >
            <x-icon name="chevron-right" class="h-5 w-5" />
        </button>

        <div class="hidden items-center gap-2 text-xs sm:flex">
            <a href="{{ route('portal') }}" class="font-semibold text-ink transition hover:text-brand-600" title="Kembali ke Portal">Gercep Studio</a>
            <span class="text-faint">/</span>
            <span class="font-medium text-muted">@yield('section', 'Dashboard')</span>
        </div>
        <div class="truncate text-[13px] font-semibold text-ink sm:hidden">@yield('section', 'Dashboard')</div>
    @endif

    @unless ($portal)
        <button
            type="button"
            @click="openGlobalSearch($el)"
            class="ml-2 hidden w-56 items-center gap-2.5 rounded-xl border border-line bg-surface-muted px-3 py-1.5 text-[12px] text-muted transition hover:border-line-strong hover:bg-surface md:flex"
            aria-label="Cari cepat"
            title="Cari cepat (⌘K)"
        >
            <x-icon name="search" class="h-3.5 w-3.5 text-faint" />
            <span class="flex-1 text-left">Cari cepat...</span>
            <kbd class="text-[10px] font-bold text-faint">⌘K</kbd>
        </button>
    @endunless

    <div class="ml-auto flex items-center gap-1.5">
        <button
            type="button"
            class="icon-btn group"
            @click="toggleFavorite()"
            :disabled="favoriteBusy"
            :aria-pressed="isFavorited()"
            :title="isFavorited() ? 'Hapus halaman ini dari favorit' : 'Simpan halaman ini ke favorit'"
            :aria-label="isFavorited() ? 'Hapus halaman ini dari favorit' : 'Simpan halaman ini ke favorit'"
            :class="favoriteBusy ? 'opacity-50' : ''"
        >
            <x-icon name="star" class="h-[18px] w-[18px] transition-colors" x-bind:class="isFavorited() ? 'fill-current text-amber-500' : 'text-faint group-hover:text-amber-500'" />
        </button>

        <div class="relative">
            <button type="button" class="btn-primary btn-sm" @click="quickCreate = !quickCreate" :aria-expanded="quickCreate">
                <x-icon name="plus" class="h-3.5 w-3.5" />
                <span class="hidden sm:inline">Buat</span>
                <x-icon name="chevron-down" class="hidden h-3 w-3 opacity-80 sm:block" />
            </button>
            <div
                x-show="quickCreate"
                x-cloak
                @click.outside="quickCreate = false"
                x-transition
                class="absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-xl border border-line bg-surface p-1.5 shadow-pop"
            >
                <p class="px-2.5 pb-1.5 pt-1 text-[10px] font-bold uppercase tracking-[0.08em] text-faint">Buat baru</p>
                <a href="{{ route('clients.create') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[12.5px] font-medium text-subtle hover:bg-surface-hover hover:text-ink">
                    <x-icon name="users" class="h-4 w-4 shrink-0 text-faint" />
                    Klien baru
                </a>
                <a href="{{ route('projects.create') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[12.5px] font-medium text-subtle hover:bg-surface-hover hover:text-ink">
                    <x-icon name="folder" class="h-4 w-4 shrink-0 text-faint" />
                    Proyek baru
                </a>
                @if (auth()->user()->isAdmin())
                    <div class="my-1 border-t border-line-soft"></div>
                    <a href="{{ route('users.create') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[12.5px] font-medium text-subtle hover:bg-surface-hover hover:text-ink">
                        <x-icon name="user-plus" class="h-4 w-4 shrink-0 text-faint" />
                        Pengguna baru
                    </a>
                @endif
            </div>
        </div>

        <div class="relative">
            <button
                type="button"
                class="flex items-center gap-2 rounded-lg py-1 pl-1 pr-1.5 transition hover:bg-surface-hover sm:pr-2"
                @click="userMenu = !userMenu"
                :aria-expanded="userMenu"
            >
                <x-avatar :user="auth()->user()" size="h-7 w-7" text="text-[10px]" />
                <div class="hidden text-left sm:block">
                    <p class="max-w-[130px] truncate text-[11.5px] font-semibold leading-4 text-ink">{{ auth()->user()->name }}</p>
                    <p class="text-[9.5px] font-medium leading-3 text-faint">{{ auth()->user()->employee_code }}</p>
                </div>
                <x-icon name="chevron-down" class="hidden h-3 w-3 text-faint sm:block" />
            </button>
            <div
                x-show="userMenu"
                x-cloak
                @click.outside="userMenu = false"
                x-transition
                class="absolute right-0 z-50 mt-2 w-64 overflow-hidden rounded-xl border border-line bg-surface shadow-pop"
            >
                <div class="flex items-center gap-3 border-b border-line-soft p-4">
                    <x-avatar :user="auth()->user()" size="h-10 w-10" text="text-xs" />
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-semibold text-ink">{{ auth()->user()->name }}</p>
                        <p class="truncate text-[11px] text-muted">{{ auth()->user()->email }}</p>
                        <div class="mt-1 flex items-center gap-1.5">
                            <span class="font-mono text-[10px] font-semibold text-faint">{{ auth()->user()->employee_code }}</span>
                            <x-status-badge type="role" :status="auth()->user()->role" />
                        </div>
                    </div>
                </div>
                @if (auth()->user()->isAdmin())
                    <div class="p-1.5">
                        <a href="{{ route('users.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[12.5px] font-medium text-subtle hover:bg-surface-hover">
                            <x-icon name="settings" class="h-4 w-4 text-faint" />
                            Kelola pengguna
                        </a>
                        <a href="{{ route('users.edit', auth()->user()) }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[12.5px] font-medium text-subtle hover:bg-surface-hover">
                            <x-icon name="key" class="h-4 w-4 text-faint" />
                            Reset password saya
                        </a>
                    </div>
                @endif
                <div class="border-t border-line-soft p-1.5">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-[12.5px] font-medium text-[#AE2E24] hover:bg-danger-soft">
                            <x-icon name="logout" class="h-4 w-4" />
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
