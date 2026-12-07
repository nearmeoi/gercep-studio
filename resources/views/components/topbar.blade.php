<header class="app-topbar sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-line bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
    <button
        type="button"
        class="icon-btn -ml-1 lg:hidden"
        @click="mobileNav = true"
        :aria-expanded="mobileNav"
        aria-controls="mobile-nav-drawer"
        aria-label="Buka menu"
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
        <span class="font-semibold text-ink">Gercep Studio</span>
        <span class="text-faint">/</span>
        <span class="font-medium text-muted">@yield('section', 'Dashboard')</span>
    </div>
    <div class="truncate text-[13px] font-semibold text-ink sm:hidden">@yield('section', 'Dashboard')</div>

    <div class="ml-auto flex items-center gap-1.5">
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
                class="absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-xl border border-line bg-white p-1.5 shadow-pop"
            >
                <p class="px-2.5 pb-1.5 pt-1 text-[10px] font-bold uppercase tracking-[0.08em] text-faint">Buat baru</p>
                <a href="{{ route('clients.create') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[12.5px] font-medium text-subtle hover:bg-[#F1F2F4] hover:text-ink">
                    <span class="flex h-7 w-7 items-center justify-center rounded-md bg-info-soft text-brand-600"><x-icon name="users" class="h-3.5 w-3.5" /></span>
                    Klien baru
                </a>
                <a href="{{ route('projects.create') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[12.5px] font-medium text-subtle hover:bg-[#F1F2F4] hover:text-ink">
                    <span class="flex h-7 w-7 items-center justify-center rounded-md bg-purple-soft text-[#5E4DB2]"><x-icon name="folder" class="h-3.5 w-3.5" /></span>
                    Proyek baru
                </a>
                @if (auth()->user()->isDirector())
                    <div class="my-1 border-t border-line-soft"></div>
                    <a href="{{ route('users.create') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[12.5px] font-medium text-subtle hover:bg-[#F1F2F4] hover:text-ink">
                        <span class="flex h-7 w-7 items-center justify-center rounded-md bg-success-soft text-[#216E4E]"><x-icon name="user-plus" class="h-3.5 w-3.5" /></span>
                        Pengguna baru
                    </a>
                @endif
            </div>
        </div>

        <div class="relative">
            <button
                type="button"
                class="flex items-center gap-2 rounded-lg py-1 pl-1 pr-1.5 transition hover:bg-[#F1F2F4] sm:pr-2"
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
                class="absolute right-0 z-50 mt-2 w-64 overflow-hidden rounded-xl border border-line bg-white shadow-pop"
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
                @if (auth()->user()->isDirector())
                    <div class="p-1.5">
                        <a href="{{ route('users.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[12.5px] font-medium text-subtle hover:bg-[#F1F2F4]">
                            <x-icon name="settings" class="h-4 w-4 text-faint" />
                            Kelola pengguna
                        </a>
                        <a href="{{ route('users.edit', auth()->user()) }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[12.5px] font-medium text-subtle hover:bg-[#F1F2F4]">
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
