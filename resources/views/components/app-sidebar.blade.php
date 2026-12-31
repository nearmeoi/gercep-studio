<aside class="app-sidebar on-brand fixed inset-y-0 left-0 z-30 hidden w-[248px] lg:block">
    <x-sidebar-content />
</aside>

<div
    x-show="mobileNav"
    x-cloak
    id="mobile-nav-drawer"
    class="fixed inset-0 z-50 lg:hidden"
    @keydown.tab="trapFocus($event, 'mobileNavPanel')"
>
    <div x-show="mobileNav" x-transition.opacity.duration.200ms class="absolute inset-0 bg-navy-950/45" @click="closeMobileNav()"></div>
    <aside
        x-ref="mobileNavPanel"
        x-show="mobileNav"
        class="app-sidebar-mobile on-brand absolute inset-y-0 left-0 flex w-[300px] max-w-[86vw] flex-col shadow-pop"
        role="dialog"
        aria-modal="true"
        aria-label="Menu navigasi"
        x-transition:enter="transition duration-300 ease-spring"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
    >
        <x-sidebar-content :mobile="true" />
    </aside>
</div>
