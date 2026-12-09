@props(['mobile' => false])

<aside
    class="app-sidebar fixed inset-y-0 left-16 z-30 hidden w-[264px] border-r border-line lg:block"
    :style="sidebarCollapsed ? 'display: none' : ''"
>
    <x-sidebar-content />
</aside>

<div
    x-show="mobileNav"
    x-cloak
    id="mobile-nav-drawer"
    class="app-sidebar-mobile fixed inset-0 z-50 lg:hidden"
    @keydown.tab="trapFocus($event, 'mobileNavPanel')"
>
    <div class="absolute inset-0 bg-navy-950/45 backdrop-blur-[1px]" @click="closeMobileNav()"></div>
    <aside
        x-ref="mobileNavPanel"
        class="app-sidebar-mobile absolute inset-y-0 left-0 flex w-[300px] max-w-[86vw] flex-col bg-surface shadow-pop"
        role="dialog"
        aria-modal="true"
        aria-label="Menu navigasi"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
    >
        <x-sidebar-content :mobile="true" />
    </aside>
</div>
