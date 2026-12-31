{{-- Lembar bawah di ponsel, panel kecil di samping sidebar pada layar besar. --}}
<div x-show="settingsOpen" x-cloak x-transition.opacity.duration.150ms class="fixed inset-0 z-[79] bg-navy-950/45 lg:bg-transparent" @click="closeSettings()" aria-hidden="true"></div>
<div
    x-ref="settingsPanel"
    x-show="settingsOpen"
    x-cloak
    x-transition:enter="transition duration-300 ease-spring"
    x-transition:enter-start="translate-y-full opacity-0 lg:translate-y-2"
    x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="translate-y-0 opacity-100"
    x-transition:leave-end="translate-y-full opacity-0 lg:translate-y-2"
    @keydown.tab="trapFocus($event, 'settingsPanel')"
    class="settings-sheet-panel scrollbar-thin fixed inset-x-0 bottom-0 z-[80] max-h-[85vh] overflow-y-auto rounded-t-2xl bg-surface p-2 pb-[calc(0.5rem+env(safe-area-inset-bottom))] shadow-pop lg:inset-x-auto lg:bottom-4 lg:left-[256px] lg:w-[300px] lg:rounded-2xl lg:pb-2"
    role="dialog"
    aria-modal="true"
    aria-label="Akun dan pengaturan"
>
    <x-settings-panel />
</div>
