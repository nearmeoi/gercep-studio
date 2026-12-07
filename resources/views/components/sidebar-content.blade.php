@props(['mobile' => false])

@php
    $route = request()->route();
    $sidebarProject = $route?->parameter('project') ?? $route?->parameter('task')?->project;
    $sidebarClient = $route?->parameter('client');

    $navData = once(function () {
        $clientCounts = array_fill_keys(array_keys(\App\Models\Client::STATUSES), 0);
        \App\Models\Client::query()->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->get()
            ->each(function ($row) use (&$clientCounts) {
                $clientCounts[$row->status] = (int) $row->aggregate;
            });

        $projectCounts = array_fill_keys(array_keys(\App\Models\Project::STATUSES), 0);
        \App\Models\Project::query()->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->get()
            ->each(function ($row) use (&$projectCounts) {
                $projectCounts[$row->status] = (int) $row->aggregate;
            });

        return [
            'clients' => $clientCounts,
            'projects' => $projectCounts,
            'overdue' => \App\Models\Client::overdueFollowUp()->count(),
            'active_projects' => $projectCounts[\App\Models\Project::STATUS_BERJALAN] ?? 0,
        ];
    });

    $navClientCounts = $navData['clients'];
    $navProjectCounts = $navData['projects'];
    $navOverdueCount = $navData['overdue'];
    $navActiveProjects = $navData['active_projects'];

    $isDashboard = request()->routeIs('dashboard');
    $isClients = request()->routeIs('clients.*');
    $isProjects = request()->routeIs('projects.*') || request()->routeIs('tasks.*');
    $isUsers = request()->routeIs('users.*');

    $clientDots = [
        'baru' => 'bg-brand-400',
        'dihubungi' => 'bg-teal',
        'negosiasi' => 'bg-warning',
        'deal' => 'bg-success',
        'gagal' => 'bg-danger',
    ];
    $projectDots = [
        'berjalan' => 'bg-brand-400',
        'selesai' => 'bg-success',
        'tertunda' => 'bg-warning',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex h-full flex-col']) }}>
    <div class="flex h-14 shrink-0 items-center gap-2.5 border-b border-line px-4">
        <x-brand-mark class="h-7 w-7" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-[12.5px] font-bold tracking-[-0.01em] text-ink">Gercep Studio</p>
            <p class="text-[10px] font-medium text-faint">Client &amp; Project Hub</p>
        </div>
        @if ($mobile)
            <button type="button" class="icon-btn -mr-1" @click="mobileNav = false" aria-label="Tutup menu">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        @else
            <x-icon name="chevron-down" class="h-3.5 w-3.5 text-faint" />
        @endif
    </div>

    <nav class="scrollbar-thin flex-1 overflow-y-auto px-2 pb-4">
        <p class="sidebar-label">Ruang kerja</p>

        <a href="{{ route('dashboard') }}" class="sidebar-link {{ $isDashboard ? 'sidebar-link-active' : '' }}">
            <x-icon name="dashboard" class="h-4 w-4 {{ $isDashboard ? 'text-brand-600' : 'text-faint' }}" />
            <span>Dashboard</span>
        </a>

        <a href="{{ route('clients.index') }}" class="sidebar-link {{ $isClients ? 'sidebar-link-active' : '' }}">
            <x-icon name="users" class="h-4 w-4 {{ $isClients ? 'text-brand-600' : 'text-faint' }}" />
            <span>Klien</span>
            @if ($navOverdueCount > 0)
                <span class="ml-auto rounded-full bg-danger-soft px-1.5 text-[10px] font-bold text-[#AE2E24]">{{ $navOverdueCount }}</span>
            @endif
        </a>

        <a href="{{ route('projects.index') }}" class="sidebar-link {{ $isProjects ? 'sidebar-link-active' : '' }}">
            <x-icon name="folder" class="h-4 w-4 {{ $isProjects ? 'text-brand-600' : 'text-faint' }}" />
            <span>Proyek</span>
            @if ($navActiveProjects > 0)
                <span class="ml-auto rounded-full bg-[#F1F2F4] px-1.5 text-[10px] font-semibold text-muted">{{ $navActiveProjects }}</span>
            @endif
        </a>

        @if (auth()->user()->isDirector())
            <a href="{{ route('users.index') }}" class="sidebar-link {{ $isUsers ? 'sidebar-link-active' : '' }}">
                <x-icon name="user" class="h-4 w-4 {{ $isUsers ? 'text-brand-600' : 'text-faint' }}" />
                <span>Pengguna</span>
            </a>
        @endif

        @if ($isDashboard)
            <p class="sidebar-label">Pantauan</p>
            <a href="{{ route('clients.index', ['overdue' => 1]) }}" class="sidebar-link">
                <span class="h-1.5 w-1.5 rounded-full bg-danger"></span>
                <span>Follow-up terlambat</span>
                @if ($navOverdueCount > 0)
                    <span class="ml-auto rounded-full bg-danger-soft px-1.5 text-[10px] font-bold text-[#AE2E24]">{{ $navOverdueCount }}</span>
                @endif
            </a>
            <a href="{{ route('clients.index', ['status' => 'baru']) }}" class="sidebar-link">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-400"></span>
                <span>Lead baru</span>
                <span class="ml-auto text-[10px] font-semibold text-faint">{{ $navClientCounts['baru'] }}</span>
            </a>
            <a href="{{ route('clients.index', ['status' => 'negosiasi']) }}" class="sidebar-link">
                <span class="h-1.5 w-1.5 rounded-full bg-warning"></span>
                <span>Negosiasi</span>
                <span class="ml-auto text-[10px] font-semibold text-faint">{{ $navClientCounts['negosiasi'] }}</span>
            </a>
            <a href="{{ route('projects.index', ['status' => 'berjalan']) }}" class="sidebar-link">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-400"></span>
                <span>Proyek berjalan</span>
                <span class="ml-auto text-[10px] font-semibold text-faint">{{ $navActiveProjects }}</span>
            </a>
        @endif

        @if ($isClients)
            <p class="sidebar-label">Pipeline klien</p>
            <a href="{{ route('clients.index') }}" class="sidebar-link {{ request()->routeIs('clients.index') && ! request('status') && ! request('overdue') ? 'sidebar-link-active' : '' }}">
                <x-icon name="list" class="h-4 w-4 {{ request()->routeIs('clients.index') && ! request('status') && ! request('overdue') ? 'text-brand-600' : 'text-faint' }}" />
                <span>Semua klien</span>
                <span class="ml-auto text-[10px] font-semibold text-faint">{{ array_sum($navClientCounts) }}</span>
            </a>
            @foreach (\App\Models\Client::STATUSES as $key => $label)
                <a href="{{ route('clients.index', ['status' => $key]) }}" class="sidebar-link {{ request()->routeIs('clients.index') && request('status') === $key ? 'sidebar-link-active' : '' }}">
                    <span class="ml-1 h-1.5 w-1.5 rounded-full {{ $clientDots[$key] ?? 'bg-faint' }}"></span>
                    <span>{{ $label }}</span>
                    <span class="ml-auto text-[10px] font-semibold text-faint">{{ $navClientCounts[$key] ?? 0 }}</span>
                </a>
            @endforeach
            <a href="{{ route('clients.index', ['overdue' => 1]) }}" class="sidebar-link {{ request('overdue') ? 'sidebar-link-active' : '' }}">
                <x-icon name="clock" class="h-4 w-4 {{ request('overdue') ? 'text-[#AE2E24]' : 'text-faint' }}" />
                <span>Follow-up terlambat</span>
                @if ($navOverdueCount > 0)
                    <span class="ml-auto rounded-full bg-danger-soft px-1.5 text-[10px] font-bold text-[#AE2E24]">{{ $navOverdueCount }}</span>
                @endif
            </a>

            <p class="sidebar-label">Sumber</p>
            @foreach (\App\Models\Client::SOURCES as $key => $label)
                <a href="{{ route('clients.index', ['source' => $key]) }}" class="sidebar-link {{ request()->routeIs('clients.index') && request('source') === $key ? 'sidebar-link-active' : '' }}">
                    <x-icon :name="$key === 'referral' ? 'sparkles' : 'arrow-up-right'" class="h-4 w-4 {{ request('source') === $key ? 'text-brand-600' : 'text-faint' }}" />
                    <span>{{ $label }}</span>
                </a>
            @endforeach

            @if ($sidebarClient)
                <p class="sidebar-label">Klien ini</p>
                <div class="mx-2 mb-2 rounded-lg border border-line bg-[#FAFBFC] p-2.5">
                    <p class="truncate text-xs font-semibold text-ink">{{ $sidebarClient->name }}</p>
                    <p class="truncate text-[10.5px] text-muted">{{ $sidebarClient->company ?: 'Tanpa perusahaan' }}</p>
                </div>
                <a href="{{ route('clients.show', $sidebarClient) }}" class="sidebar-link {{ request()->routeIs('clients.show') ? 'sidebar-link-active' : '' }}">
                    <x-icon name="list" class="h-4 w-4" />
                    <span>Ringkasan</span>
                </a>
                <a href="{{ route('clients.edit', $sidebarClient) }}" class="sidebar-link {{ request()->routeIs('clients.edit') ? 'sidebar-link-active' : '' }}">
                    <x-icon name="pencil" class="h-4 w-4" />
                    <span>Edit data</span>
                </a>
                <a href="{{ route('projects.create', ['client_id' => $sidebarClient->id]) }}" class="sidebar-link">
                    <x-icon name="plus" class="h-4 w-4" />
                    <span>Buat proyek</span>
                </a>
            @endif
        @endif

        @if ($isProjects)
            <p class="sidebar-label">Status proyek</p>
            <a href="{{ route('projects.index') }}" class="sidebar-link {{ request()->routeIs('projects.index') && ! request('status') ? 'sidebar-link-active' : '' }}">
                <x-icon name="list" class="h-4 w-4 {{ request()->routeIs('projects.index') && ! request('status') ? 'text-brand-600' : 'text-faint' }}" />
                <span>Semua proyek</span>
                <span class="ml-auto text-[10px] font-semibold text-faint">{{ array_sum($navProjectCounts) }}</span>
            </a>
            @foreach (\App\Models\Project::STATUSES as $key => $label)
                <a href="{{ route('projects.index', ['status' => $key]) }}" class="sidebar-link {{ request()->routeIs('projects.index') && request('status') === $key ? 'sidebar-link-active' : '' }}">
                    <span class="ml-1 h-1.5 w-1.5 rounded-full {{ $projectDots[$key] ?? 'bg-faint' }}"></span>
                    <span>{{ $label }}</span>
                    <span class="ml-auto text-[10px] font-semibold text-faint">{{ $navProjectCounts[$key] ?? 0 }}</span>
                </a>
            @endforeach

            @if ($sidebarProject)
                <p class="sidebar-label">Proyek ini</p>
                <div class="mx-2 mb-2 rounded-lg border border-line bg-[#FAFBFC] p-2.5">
                    <p class="truncate text-xs font-semibold text-ink">{{ $sidebarProject->name }}</p>
                    <p class="truncate text-[10.5px] text-muted">{{ $sidebarProject->progress_percent }}% selesai</p>
                </div>
                <a href="{{ route('projects.show', $sidebarProject) }}" class="sidebar-link {{ request()->routeIs('projects.show') ? 'sidebar-link-active' : '' }}">
                    <x-icon name="list-checks" class="h-4 w-4" />
                    <span>Semua tugas</span>
                </a>
                <a href="{{ route('projects.weekly', $sidebarProject) }}" class="sidebar-link {{ request()->routeIs('projects.weekly') ? 'sidebar-link-active' : '' }}">
                    <x-icon name="calendar" class="h-4 w-4" />
                    <span>Minggu ini</span>
                </a>
                <a href="{{ route('projects.report', $sidebarProject) }}" class="sidebar-link {{ request()->routeIs('projects.report') ? 'sidebar-link-active' : '' }}">
                    <x-icon name="file-text" class="h-4 w-4" />
                    <span>Laporan mingguan</span>
                </a>
                <a href="{{ route('projects.edit', $sidebarProject) }}" class="sidebar-link {{ request()->routeIs('projects.edit') ? 'sidebar-link-active' : '' }}">
                    <x-icon name="settings" class="h-4 w-4" />
                    <span>Pengaturan</span>
                </a>
            @endif
        @endif

        @if ($isUsers)
            <p class="sidebar-label">Akses</p>
            <a href="{{ route('users.index') }}" class="sidebar-link {{ request()->routeIs('users.index') ? 'sidebar-link-active' : '' }}">
                <x-icon name="users" class="h-4 w-4" />
                <span>Daftar pengguna</span>
            </a>
            <a href="{{ route('users.create') }}" class="sidebar-link {{ request()->routeIs('users.create') ? 'sidebar-link-active' : '' }}">
                <x-icon name="user-plus" class="h-4 w-4" />
                <span>Tambah pengguna</span>
            </a>
            <div class="mx-2 mt-3 rounded-lg border border-line bg-[#FAFBFC] p-2.5">
                <p class="flex items-center gap-1.5 text-[10.5px] font-semibold text-subtle">
                    <x-icon name="shield" class="h-3.5 w-3.5 text-brand-500" />
                    Khusus Direktur/Admin
                </p>
                <p class="mt-1 text-[10.5px] leading-4 text-muted">Kelola kode karyawan, role, dan reset password tim.</p>
            </div>
        @endif
    </nav>

    <div class="shrink-0 border-t border-line p-3">
        <div class="rounded-xl border border-brand-100 bg-gradient-to-br from-brand-50 to-white p-3">
            <div class="flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white text-brand-600 shadow-sm">
                    <x-icon name="globe" class="h-4 w-4" />
                </span>
                <p class="text-[11.5px] font-semibold text-brand-700">Bagikan progres</p>
            </div>
            <p class="mt-1.5 text-[10.5px] leading-4 text-muted">Klien dapat memantau progres lewat tautan publik tanpa perlu login.</p>
        </div>
        <button type="button" class="sidebar-link mt-1.5 w-full" @click="$dispatch('open-help')">
            <x-icon name="help-circle" class="h-4 w-4 text-faint" />
            <span>Bantuan &amp; panduan</span>
            <x-icon name="chevron-right" class="ml-auto h-3.5 w-3.5 text-faint" />
        </button>
    </div>
</div>
