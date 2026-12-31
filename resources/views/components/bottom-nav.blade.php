@php $modules = collect(app(\App\Support\ModuleRegistry::class)->navigation(auth()->user(), request()))->where('key', '!=', 'executive')->take(4); @endphp

<nav class="bottom-nav lg:hidden" aria-label="Modul utama" data-tour="mobile-modules">
    @foreach ($modules as $module)
        <a href="{{ $module['url'] }}" class="bottom-nav-item" data-module="{{ $module['key'] }}" @if ($module['active']) aria-current="true" @endif>
            <span class="relative flex h-7 w-14 items-center justify-center">
                @if ($module['active'])
                    <span class="bottom-nav-pill" aria-hidden="true"></span>
                @endif
                <x-icon :name="$module['icon']" class="relative h-5 w-5" />
            </span>
            {{ $module['label'] }}
        </a>
    @endforeach
    <button type="button" class="bottom-nav-item" @click="openMobileNav($el)" :aria-expanded="mobileNav" aria-controls="mobile-nav-drawer" data-tour="mobile-menu">
        <span class="flex h-7 w-14 items-center justify-center"><x-icon name="menu" class="h-5 w-5" /></span>
        Menu
    </button>
</nav>
