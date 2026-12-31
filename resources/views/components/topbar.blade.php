{{-- Hanya di ponsel. Di layar besar semuanya ada di sidebar. --}}
<header class="app-topbar sticky top-0 z-30 flex h-14 items-center gap-0.5 pl-4 pr-2 lg:hidden">
    <a href="{{ route('portal') }}" class="mr-2 shrink-0" aria-label="Buka portal"><x-brand-mark class="h-7 w-7" /></a>
    <p class="min-w-0 flex-1 truncate text-[15px] font-bold text-ink">@yield('section', 'Beranda')</p>
    <button type="button" class="icon-btn h-10 w-10" @click="openGlobalSearch($el)" aria-label="Cari cepat" aria-haspopup="dialog">
        <x-icon name="search" class="h-[19px] w-[19px]" />
    </button>
    <x-quick-create />
    <x-bell-button data-tour="mobile-notifications" />
</header>
