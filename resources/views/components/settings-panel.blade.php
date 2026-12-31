@props(['mobile' => false])

<div data-tour="settings-panel">
<div class="flex items-start justify-between border-b border-line px-4 py-3">
    <div>
        <p class="text-[14px] font-bold text-ink">Pengaturan</p>
        <p class="mt-0.5 text-xs font-medium text-muted">Akun &amp; tampilan</p>
    </div>
    <button type="button" class="icon-btn" @click="closeSettings()" aria-label="Tutup pengaturan">
        <x-icon name="x" class="h-4 w-4" />
    </button>
</div>

<div class="flex items-center gap-3 border-b border-line px-4 py-3">
    <x-avatar :user="auth()->user()" size="h-10 w-10" text="text-xs" />
    <div class="min-w-0">
        <p class="truncate text-[13.5px] font-bold text-ink">{{ auth()->user()->name }}</p>
        <p class="mt-0.5 truncate text-[12px] font-medium text-muted">{{ auth()->user()->employee_code }} — {{ auth()->user()->role_label }}</p>
    </div>
</div>

<div class="border-b border-line px-4 py-3">
    <div class="flex items-center gap-2">
        <x-icon name="palette" class="h-3.5 w-3.5 text-faint" />
        <p class="text-xs font-bold uppercase tracking-[0.08em] text-faint">Tampilan</p>
    </div>

    <div class="mt-2 grid grid-cols-2 gap-2" role="group" aria-label="Warna tema">
        <button
            type="button"
            class="appearance-option"
            @click="setTheme('blue')"
            :aria-pressed="theme === 'blue' && mode === 'light'"
        >
            <span class="appearance-swatch appearance-swatch-blue" aria-hidden="true"></span>
            <span>Biru</span>
            <x-icon name="check" class="ml-auto h-3.5 w-3.5" x-show="theme === 'blue' && mode === 'light'" x-cloak />
        </button>
        <button
            type="button"
            class="appearance-option"
            @click="setTheme('purple')"
            :aria-pressed="theme === 'purple'"
        >
            <span class="appearance-swatch appearance-swatch-purple" aria-hidden="true"></span>
            <span>Ungu</span>
            <x-icon name="check" class="ml-auto h-3.5 w-3.5" x-show="theme === 'purple'" x-cloak />
        </button>
    </div>

    <button
        type="button"
        class="appearance-row"
        @click="toggleDark()"
        :aria-pressed="mode === 'dark'"
    >
        <x-icon name="moon" class="h-3.5 w-3.5" x-show="mode !== 'dark'" />
        <x-icon name="sun" class="h-3.5 w-3.5" x-show="mode === 'dark'" x-cloak />
        <span>Mode gelap</span>
        <span class="ml-auto text-xs font-medium text-faint">Ungu hitam</span>
        <span class="appearance-switch" aria-hidden="true"><span></span></span>
    </button>

    <button
        type="button"
        class="appearance-row"
        @click="toggleCelebrations()"
        :aria-pressed="celebrations"
    >
        <x-icon name="sparkles" class="h-3.5 w-3.5" />
        <span>Animasi perayaan</span>
        <span class="ml-auto text-xs font-medium text-faint">Saat Deal &amp; selesai</span>
        <span class="appearance-switch" aria-hidden="true"><span></span></span>
    </button>
</div>

<div class="p-2">
        <a href="{{ route('profile.show') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-[13px] font-medium text-subtle transition hover:bg-surface-hover hover:text-ink">
            <x-icon name="key" class="h-4 w-4" />
            Profil &amp; password
        </a>
    <form method="POST" action="{{ route('tutorial.replay') }}">
        @csrf
        <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-left text-[13px] font-medium text-subtle transition hover:bg-surface-hover hover:text-ink">
            <x-icon name="refresh" class="h-4 w-4" />
            Ulangi tur singkat
        </button>
    </form>
    <button type="button" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-left text-[13px] font-medium text-subtle transition hover:bg-surface-hover hover:text-ink" @click="closeSettings(false); $dispatch('open-help')">
        <x-icon name="help-circle" class="h-4 w-4" />
        Bantuan &amp; panduan
    </button>
    @unless ($mobile)
        <button type="button" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-left text-[13px] font-medium text-subtle transition hover:bg-surface-hover hover:text-ink" @click="closeSettings(); sidebarCollapsed = true">
            <x-icon name="chevron-left" class="h-4 w-4" />
            Ciutkan sidebar
        </button>
    @endunless
</div>
</div>
