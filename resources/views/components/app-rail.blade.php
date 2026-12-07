@php
    $isDashboard = request()->routeIs('dashboard');
    $isClients = request()->routeIs('clients.*');
    $isProjects = request()->routeIs('projects.*') || request()->routeIs('tasks.*');
    $isUsers = request()->routeIs('users.*');
@endphp

<aside class="app-rail fixed inset-y-0 left-0 z-40 hidden w-14 flex-col items-center bg-navy-900 py-3 lg:flex">
    <a href="{{ route('dashboard') }}" class="flex h-9 w-9 items-center justify-center" title="Gercep Studio">
        <x-brand-mark class="h-8 w-8" />
    </a>

    <div class="mt-6 flex flex-col items-center gap-1">
        <a href="{{ route('dashboard') }}" class="rail-link {{ $isDashboard ? 'rail-link-active' : '' }}" title="Dashboard" aria-label="Dashboard">
            <x-icon name="dashboard" class="h-[18px] w-[18px]" />
            @if ($isDashboard)
                <span class="absolute -left-2 h-5 w-[3px] rounded-r-full bg-white"></span>
            @endif
        </a>
        <a href="{{ route('clients.index') }}" class="rail-link {{ $isClients ? 'rail-link-active' : '' }}" title="Klien" aria-label="Klien">
            <x-icon name="users" class="h-[18px] w-[18px]" />
            @if ($isClients)
                <span class="absolute -left-2 h-5 w-[3px] rounded-r-full bg-white"></span>
            @endif
        </a>
        <a href="{{ route('projects.index') }}" class="rail-link {{ $isProjects ? 'rail-link-active' : '' }}" title="Proyek" aria-label="Proyek">
            <x-icon name="folder" class="h-[18px] w-[18px]" />
            @if ($isProjects)
                <span class="absolute -left-2 h-5 w-[3px] rounded-r-full bg-white"></span>
            @endif
        </a>
        @if (auth()->user()->isDirector())
            <a href="{{ route('users.index') }}" class="rail-link {{ $isUsers ? 'rail-link-active' : '' }}" title="Pengguna" aria-label="Pengguna">
                <x-icon name="user" class="h-[18px] w-[18px]" />
                @if ($isUsers)
                    <span class="absolute -left-2 h-5 w-[3px] rounded-r-full bg-white"></span>
                @endif
            </a>
        @endif
        <span class="my-2 h-px w-6 bg-white/10"></span>
        <a href="{{ route('clients.create') }}" class="rail-link" title="Tambah klien" aria-label="Tambah klien">
            <x-icon name="plus" class="h-[18px] w-[18px]" />
        </a>
    </div>

    <div class="mt-auto flex flex-col items-center gap-2">
        <button type="button" class="rail-link" @click="$dispatch('open-help')" title="Bantuan" aria-label="Bantuan">
            <x-icon name="help-circle" class="h-[18px] w-[18px]" />
        </button>
        <a
            href="{{ auth()->user()->isDirector() ? route('users.edit', auth()->user()) : route('dashboard') }}"
            class="rounded-full ring-2 ring-white/20 transition hover:ring-white/40"
            title="{{ auth()->user()->name }} · {{ auth()->user()->employee_code }}"
        >
            <x-avatar :user="auth()->user()" size="h-8 w-8" text="text-[10px]" />
        </a>
    </div>
</aside>
