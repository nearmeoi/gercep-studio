<div
    x-show="settingsOpen"
    x-cloak
    x-transition.opacity.duration.150ms
    @keydown.tab="trapFocus($event, 'mobileSettingsPanel')"
    class="fixed inset-0 z-[80] lg:hidden"
    role="dialog"
    aria-modal="true"
    aria-labelledby="mobile-settings-title"
>
    <div class="absolute inset-0 bg-navy-950/45 backdrop-blur-[1px]" @click="closeSettings()"></div>

    <div
        x-ref="mobileSettingsPanel"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-full"
        x-transition:enter-end="translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-y-0"
        x-transition:leave-end="translate-y-full"
        class="settings-sheet-panel absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-2xl bg-white pb-[env(safe-area-inset-bottom)] shadow-pop scrollbar-thin"
    >
        <h2 id="mobile-settings-title" class="sr-only">Pengaturan</h2>
        <x-settings-panel :mobile="true" />
    </div>
</div>
