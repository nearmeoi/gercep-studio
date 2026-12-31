<header class="app-topbar sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-surface/95 px-4 backdrop-blur sm:px-6 lg:px-8">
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
        <a href="{{ route('dashboard') }}" class="font-semibold text-ink transition hover:text-brand-600" title="Kembali ke Beranda">Gercep Studio</a>
        <span class="text-faint">/</span>
        <span class="font-medium text-muted">@yield('section', 'Beranda')</span>
    </div>
    <div class="truncate text-[13px] font-semibold text-ink sm:hidden">@yield('section', 'Beranda')</div>

        <button
            type="button"
            @click="openGlobalSearch($el)"
            class="ml-2 hidden w-56 items-center gap-2.5 rounded-xl border border-line bg-surface-muted px-3 py-1.5 text-[12px] text-muted transition hover:border-line-strong hover:bg-surface md:flex"
            aria-label="Cari cepat"
            title="Cari cepat (Ctrl+K)"
        >
            <x-icon name="search" class="h-3.5 w-3.5 text-faint" />
            <span class="flex-1 text-left">Cari cepat...</span>
            <kbd class="text-[11px] font-bold text-faint">Ctrl K</kbd>
        </button>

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

        <div class="relative" data-tour="quick-create">
            <button type="button" class="btn-primary btn-sm" aria-label="Buat baru" @click="quickCreate = !quickCreate" :aria-expanded="quickCreate">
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
                <p class="px-2.5 pb-1.5 pt-1 text-[11px] font-bold uppercase tracking-[0.08em] text-faint">Buat baru</p>
                @foreach (app(\App\Support\ModuleRegistry::class)->actions(auth()->user()) as $action)
                    <a href="{{ $action['url'] }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[13px] font-medium text-subtle hover:bg-surface-hover hover:text-ink">
                        <x-icon :name="$action['icon']" class="h-4 w-4 shrink-0 text-faint" />
                        {{ $action['label'] }}
                    </a>
                @endforeach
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
                    <p class="max-w-[130px] truncate text-xs font-semibold leading-4 text-ink">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] font-medium leading-3 text-faint">{{ auth()->user()->employee_code }}</p>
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
                        <p class="truncate text-xs text-muted">{{ auth()->user()->email }}</p>
                        <div class="mt-1 flex items-center gap-1.5">
                            <span class="text-[11px] font-semibold text-faint">{{ auth()->user()->employee_code }}</span>
                            <x-status-badge type="role" :status="auth()->user()->role" />
                        </div>
                    </div>
                </div>
                <div class="p-1.5">
                    <a href="{{ route('profile.show') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[13px] font-medium text-subtle hover:bg-surface-hover">
                        <x-icon name="key" class="h-4 w-4 text-faint" />
                        Profil &amp; password
                    </a>
                </div>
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
