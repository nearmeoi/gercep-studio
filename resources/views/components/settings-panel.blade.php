<div data-tour="settings-panel">
    <div class="flex items-center gap-3 px-3 pb-3 pt-2">
        <x-avatar :user="auth()->user()" size="h-10 w-10" text="text-xs" />
        <div class="min-w-0">
            <p class="truncate text-[14px] font-bold text-ink">{{ auth()->user()->name }}</p>
            <p class="truncate text-xs text-muted">{{ auth()->user()->employee_code }} · {{ auth()->user()->role_label }}</p>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-1.5 px-1 pb-2" role="group" aria-label="Tampilan">
        <button type="button" class="appearance-option" @click="setTheme('blue')" :aria-pressed="theme === 'blue' && mode === 'light'">
            <span class="appearance-swatch appearance-swatch-blue" aria-hidden="true"></span>Biru
        </button>
        <button type="button" class="appearance-option" @click="setMode('light'); setTheme('purple')" :aria-pressed="theme === 'purple' && mode === 'light'">
            <span class="appearance-swatch appearance-swatch-purple" aria-hidden="true"></span>Ungu
        </button>
        <button type="button" class="appearance-option" @click="setMode('dark')" :aria-pressed="mode === 'dark'">
            <span class="appearance-swatch appearance-swatch-dark" aria-hidden="true"></span>Gelap
        </button>
    </div>

    <a href="{{ route('profile.show') }}" class="menu-item"><x-icon name="key" class="h-4 w-4 text-faint" />Profil &amp; password</a>
    <button type="button" class="menu-item" @click="toggleFavorite(); closeSettings()" :disabled="favoriteBusy">
        <x-icon name="star" class="h-4 w-4" x-bind:class="isFavorited() ? 'fill-current text-amber-500' : 'text-faint'" />
        <span x-text="isFavorited() ? 'Hapus halaman ini dari favorit' : 'Simpan halaman ini ke favorit'">Simpan halaman ini ke favorit</span>
    </button>
    <button type="button" class="menu-item appearance-row" @click="toggleCelebrations()" :aria-pressed="celebrations">
        <x-icon name="sparkles" class="h-4 w-4 text-faint" />Animasi perayaan
        <span class="appearance-switch" aria-hidden="true"><span></span></span>
    </button>
    <button type="button" class="menu-item" @click="closeSettings(false); mobileNav = false; $dispatch('open-help')">
        <x-icon name="help-circle" class="h-4 w-4 text-faint" />Panduan singkat
    </button>
    <form method="POST" action="{{ route('tutorial.replay') }}">
        @csrf
        <button type="submit" class="menu-item"><x-icon name="refresh" class="h-4 w-4 text-faint" />Ulangi tur singkat</button>
    </form>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="menu-item text-[var(--danger-text)]"><x-icon name="logout" class="h-4 w-4" />Keluar</button>
    </form>
</div>
