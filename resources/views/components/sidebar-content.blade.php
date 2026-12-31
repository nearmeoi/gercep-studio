@props(['mobile' => false])

@php
    $navUser = auth()->user();
    $registry = app(\App\Support\ModuleRegistry::class);
    $navCurrent = $registry->current(request());
    $navItems = $navCurrent ? $registry->sidebarItems($navCurrent, $navUser, request()) : [];
    $navAttention = app(\App\Services\AttentionService::class)->for($navUser);
    $navBadges = ['overdue' => $navAttention['overdue_count']];
@endphp

{{-- Satu-satunya navigasi: modul, lalu halaman milik modul yang sedang dibuka. --}}
<div class="flex h-full flex-col">
    <div class="flex h-16 shrink-0 items-center gap-2.5 pl-5 pr-3">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 flex-1 items-center gap-2.5 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300" title="Kembali ke Beranda">
            <x-brand-mark tone="white" class="h-8 w-8 shrink-0" />
            <span class="truncate text-[15px] font-bold tracking-[-0.01em] text-ink">Gercep Studio</span>
        </a>
        @if ($mobile)
            <button type="button" class="icon-btn h-10 w-10 shrink-0" @click="closeMobileNav()" aria-label="Tutup menu">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        @else
            <x-quick-create class="left-0" />
        @endif
    </div>

    @unless ($mobile)
        <div class="px-3 pb-3">
            <button type="button" class="nav-search" @click="openGlobalSearch($el)" aria-label="Cari cepat" title="Cari cepat (Ctrl+K)">
                <x-icon name="search" class="h-4 w-4" />
                <span class="flex-1 text-left">Cari</span>
                <kbd class="font-sans text-xs font-medium text-faint">Ctrl K</kbd>
            </button>
        </div>
    @endunless

    <nav class="scrollbar-thin flex-1 overflow-y-auto px-3 pb-4" aria-label="Navigasi utama" @unless ($mobile) data-tour="rail-modules" @endunless>
        <ul class="space-y-0.5">
            @foreach ($registry->navigation($navUser, request()) as $module)
                @php $moduleIsPage = $module['active'] && ! collect($navItems)->contains('active', true); @endphp
                <li data-module="{{ $module['key'] }}">
                    <a
                        href="{{ $module['url'] }}"
                        class="nav-module {{ $module['active'] ? 'nav-module-open' : '' }}"
                        title="{{ $module['description'] }}"
                        aria-label="Modul {{ $module['label'] }}"
                        @if ($module['active']) aria-current="{{ $moduleIsPage ? 'page' : 'true' }}" @endif
                    >
                        <span class="nav-tile"><x-icon :name="$module['icon']" class="h-[17px] w-[17px]" /></span>
                        {{ $module['label'] }}
                    </a>
                    @if ($module['active'])
                        <ul class="nav-children">
                            @foreach ($navItems as $item)
                                @php $badge = $navBadges[$item['badge'] ?? ''] ?? 0; @endphp
                                <li>
                                    <a href="{{ $item['url'] }}" class="nav-link" @if ($item['active']) aria-current="page" @endif>
                                        @if ($item['active'])
                                            <span class="nav-pill" aria-hidden="true"></span>
                                        @endif
                                        <span class="relative truncate">{{ $item['label'] }}</span>
                                        @if ($badge > 0)
                                            <span class="nav-badge" aria-label="{{ $badge }} follow-up terlambat">{{ $badge }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>

        <section x-show="favorites.length > 0" x-cloak class="mt-6" aria-label="Halaman favorit">
            <p class="px-3 pb-1 text-xs font-medium text-faint">Favorit</p>
            <template x-for="favorite in favorites" :key="favorite.id">
                <div class="group relative">
                    <a :href="favorite.path" class="nav-link" :aria-current="favoriteIsActive(favorite) ? 'page' : null">
                        <x-icon name="star" class="h-3.5 w-3.5 shrink-0 text-faint" />
                        <span class="truncate" x-text="favorite.label"></span>
                    </a>
                    <button
                        type="button"
                        class="reveal absolute right-1.5 top-1/2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-md text-faint hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                        @click="removeFavorite(favorite)"
                        :aria-label="'Hapus ' + favorite.label + ' dari favorit'"
                    >
                        <x-icon name="x" class="h-3 w-3" />
                    </button>
                </div>
            </template>
        </section>
    </nav>

    <div class="flex items-center gap-1 px-3 pb-4 pt-2">
        <button
            type="button"
            class="nav-user"
            @click="settingsOpen ? closeSettings() : openSettings($el)"
            :aria-expanded="settingsOpen"
            aria-haspopup="dialog"
            aria-label="Akun dan pengaturan"
            @unless ($mobile) data-tour="settings" @endunless
        >
            <x-avatar :user="$navUser" size="h-8 w-8" text="text-[10px]" />
            <span class="min-w-0 flex-1 truncate text-left">{{ $navUser->name }}</span>
        </button>
        @unless ($mobile)
            <x-bell-button data-tour="notifications" />
        @endunless
    </div>
</div>
