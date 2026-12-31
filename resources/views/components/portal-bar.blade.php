{{-- Kepala portal: tanpa menu samping, karena isi halamannya sendiri adalah menu. --}}
<header class="relative mx-auto flex h-[72px] w-full max-w-[1180px] items-center gap-1 px-4 sm:px-6 lg:px-10">
    <span class="mr-auto flex items-center gap-3 text-[16px] font-bold tracking-[-0.01em] text-white"><x-brand-mark tone="white" class="h-9 w-9" />Gercep Studio</span>
    <button type="button" class="icon-btn h-10 w-10" @click="openGlobalSearch($el)" aria-label="Cari cepat" title="Cari cepat (Ctrl+K)"><x-icon name="search" class="h-[19px] w-[19px]" /></button>
    <x-bell-button />
    <button type="button" class="ml-1 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-white" @click="settingsOpen ? closeSettings() : openSettings($el)" :aria-expanded="settingsOpen" aria-haspopup="dialog" aria-label="Akun dan pengaturan">
        <x-avatar :user="auth()->user()" size="h-9 w-9" text="text-[11px]" />
    </button>
</header>
