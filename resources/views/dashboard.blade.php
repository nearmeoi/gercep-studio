@extends('layouts.app')

@section('title', 'Dashboard')
@section('section', 'Dashboard')

@section('content')
<div class="space-y-6">
    <section class="app-hero relative overflow-hidden rounded-2xl px-6 py-6 text-white sm:px-8" data-tour="dashboard-hero">
        <div class="hero-glow-a pointer-events-none absolute -right-12 -top-16 h-64 w-64 rounded-full blur-3xl"></div>
        <div class="hero-glow-b pointer-events-none absolute -bottom-24 left-1/3 h-52 w-52 rounded-full blur-3xl"></div>
        <svg class="pointer-events-none absolute right-0 top-0 h-full w-1/2 opacity-20" viewBox="0 0 400 200" fill="none" preserveAspectRatio="none" aria-hidden="true">
            <path d="M120 -20 C 180 60, 80 120, 210 220 L 420 220 L 420 -20 Z" fill="url(#hero-wave-grad)" />
            <defs>
                <linearGradient id="hero-wave-grad" x1="120" y1="0" x2="400" y2="200" gradientUnits="userSpaceOnUse">
                    <stop class="hero-wave-stop-a" stop-color="#79B8FF" />
                    <stop class="hero-wave-stop-b" offset="1" stop-color="#0748A6" stop-opacity="0" />
                </linearGradient>
            </defs>
        </svg>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="hero-eyebrow text-[11.5px] font-semibold uppercase tracking-[0.08em]">{{ today()->translatedFormat('l, d F Y') }}</p>
                <h1 class="mt-1.5 text-[26px] font-bold tracking-[-0.03em] text-white sm:text-[28px]">Ringkasan hari ini</h1>
                <div class="hero-sub mt-2.5 flex flex-wrap items-center gap-3 text-[12.5px] font-medium">
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="alert-circle" class="h-3.5 w-3.5 text-rose-300" />
                        <span><strong class="font-semibold text-white">{{ $counts['overdue'] }}</strong> follow-up terlambat</span>
                    </span>
                    <span class="h-3.5 w-px bg-white/20"></span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="folder" class="hero-icon h-3.5 w-3.5" />
                        <span><strong class="font-semibold text-white">{{ $activeProjects->count() }}</strong> proyek aktif berjalan</span>
                    </span>
                </div>
                <p class="hero-sub mt-2 text-[12.5px]">Selamat datang kembali, {{ explode(' ', auth()->user()->name)[0] }}.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('clients.create') }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" />
                    Tambah klien
                </a>
                <a href="{{ route('projects.create') }}" class="btn-glass">
                    Proyek baru
                </a>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4" data-tour="dashboard-kpi">
        <a href="{{ route('clients.index', ['status' => 'baru']) }}" class="card-interactive p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-muted">Lead baru</p>
                <x-icon name="inbox" class="h-[18px] w-[18px] text-faint" strokeWidth="2" />
            </div>
            <p class="mt-3 text-[30px] font-bold leading-none tracking-[-0.03em] tabular-nums text-ink">{{ $counts['baru'] }}</p>
            <p class="mt-2 text-[12px] text-muted">Menunggu dihubungi</p>
        </a>

        <a href="{{ route('clients.index', ['status' => 'negosiasi']) }}" class="card-interactive p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-muted">Negosiasi</p>
                <x-icon name="target" class="h-[18px] w-[18px] text-faint" strokeWidth="2" />
            </div>
            <p class="mt-3 text-[30px] font-bold leading-none tracking-[-0.03em] tabular-nums text-ink">{{ $counts['negosiasi'] }}</p>
            <p class="mt-2 text-[12px] text-muted">Sedang dalam proses</p>
        </a>

        <a href="{{ route('clients.index', ['status' => 'deal']) }}" class="card-interactive p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-muted">Deal</p>
                <x-icon name="check-circle" class="h-[18px] w-[18px] text-faint" strokeWidth="2" />
            </div>
            <p class="mt-3 text-[30px] font-bold leading-none tracking-[-0.03em] tabular-nums text-ink">{{ $counts['deal'] }}</p>
            <p class="mt-2 text-[12px] text-muted">Klien yang sudah deal</p>
        </a>

        <a href="{{ route('clients.index', ['overdue' => 1]) }}" class="card-interactive border-danger/50 p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-danger">Terlambat</p>
                <x-icon name="clock" class="h-[18px] w-[18px] text-danger" strokeWidth="2" />
            </div>
            <p class="mt-3 text-[30px] font-bold leading-none tracking-[-0.03em] tabular-nums text-danger">{{ $counts['overdue'] }}</p>
            <p class="mt-2 text-[12px] font-semibold text-danger">{{ $counts['overdue'] > 0 ? 'Perlu follow-up' : 'Semua terkendali' }}</p>
        </a>
    </div>

    <div class="grid gap-4 xl:grid-cols-12">
        <section class="card xl:col-span-8">
            <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                <div>
                    <h2 class="card-title">Proyek berjalan</h2>
                    <p class="mt-0.5 text-[11px] text-muted">Progres dihitung otomatis dari tugas berstatus Done.</p>
                </div>
                <a href="{{ route('projects.index', ['status' => 'berjalan']) }}" class="btn-ghost btn-sm">
                    Lihat semua
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </div>

            @if ($activeProjects->isEmpty())
                <x-empty-state icon="folder" title="Belum ada proyek berjalan" description="Ubah status klien menjadi Deal lalu buat proyek pertama.">
                    <a href="{{ route('projects.create') }}" class="btn-secondary btn-sm">Buat proyek</a>
                </x-empty-state>
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($activeProjects as $project)
                        <a href="{{ route('projects.show', $project) }}" class="group flex items-start gap-3 px-5 py-4 transition hover:bg-surface-muted sm:items-center">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-hover text-[11px] font-bold text-subtle">
                                {{ strtoupper(mb_substr($project->name, 0, 2)) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-[13px] font-semibold text-ink group-hover:text-brand-600">{{ $project->name }}</p>
                                    <x-status-badge type="project" :status="$project->status" />
                                </div>
                                <p class="mt-0.5 truncate text-[11px] text-muted">{{ $project->client?->company ?: $project->client?->name }}</p>
                                <div class="mt-2 flex items-center gap-3">
                                    <x-progress-bar :value="$project->progress_percent" class="flex-1" />
                                    <span class="w-8 text-right text-[10.5px] font-semibold tabular-nums text-subtle">{{ $project->progress_percent }}%</span>
                                </div>
                            </div>
                            <div class="hidden shrink-0 text-right sm:block">
                                <p class="text-[10.5px] font-medium text-muted">{{ $project->done_tasks_count }}/{{ $project->tasks_count }} tugas</p>
                                <p class="mt-1 flex items-center justify-end gap-1 text-[10.5px] {{ $project->isOverdue() ? 'font-semibold text-[#AE2E24]' : 'text-faint' }}">
                                    <x-icon name="calendar" class="h-3 w-3" />
                                    {{ $project->deadline?->translatedFormat('d M Y') ?? 'Tanpa deadline' }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card xl:col-span-4" data-tour="dashboard-followups">
            <div class="flex items-start justify-between border-b border-line-soft px-5 py-4">
                <div>
                    <h2 class="card-title flex items-center gap-2">
                        Follow-up terlambat
                        @if ($counts['overdue'] > 0)
                            <span class="rounded-full bg-surface-hover px-1.5 text-[10px] font-bold text-[#AE2E24]">{{ $counts['overdue'] }}</span>
                        @endif
                    </h2>
                    <p class="mt-0.5 text-[11px] text-muted">Jadwal yang sudah lewat.</p>
                </div>
                <x-icon name="clock" class="h-4 w-4 text-[#AE2E24]" />
            </div>

            @if ($overdueClients->isEmpty())
                <div class="flex flex-col items-center px-5 py-10 text-center">
                    <x-icon name="check-circle" class="h-6 w-6 text-faint" />
                    <p class="mt-3 text-[12.5px] font-semibold text-ink">Tidak ada follow-up terlambat</p>
                    <p class="mt-1 text-[11px] leading-5 text-muted">Semua lead berjalan sesuai jadwal.</p>
                </div>
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($overdueClients as $client)
                        @php $lateDays = (int) $client->next_follow_up_date->diffInDays(today()); @endphp
                        <a href="{{ route('clients.show', $client) }}" class="flex items-start gap-3 px-5 py-3.5 transition hover:bg-[#FFFAFA]">
                            <x-avatar :user="null" :name="$client->name" size="h-8 w-8" text="text-[10px]" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[12.5px] font-semibold text-ink">{{ $client->name }}</p>
                                <p class="truncate text-[10.5px] text-muted">{{ $client->company ?: 'Tanpa perusahaan' }}</p>
                                <p class="mt-1 flex items-center gap-1 text-[10px] font-semibold text-[#AE2E24]">
                                    <x-icon name="alert-circle" class="h-3 w-3" />
                                    Terlambat {{ $lateDays }} hari
                                </p>
                            </div>
                            <x-icon name="chevron-right" class="mt-1 h-3.5 w-3.5 shrink-0 text-faint" />
                        </a>
                    @endforeach
                </div>
                <div class="border-t border-line-soft px-5 py-3">
                    <a href="{{ route('clients.index', ['overdue' => 1]) }}" class="flex items-center justify-center gap-1 text-[11px] font-semibold text-brand-600 hover:text-brand-700">
                        Lihat semua follow-up
                        <x-icon name="arrow-right" class="h-3 w-3" />
                    </a>
                </div>
            @endif
        </section>
    </div>

    <div class="grid gap-4 xl:grid-cols-12">
        <section class="card xl:col-span-6">
            <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                <div>
                    <h2 class="card-title">Follow-up hari ini</h2>
                    <p class="mt-0.5 text-[11px] text-muted">{{ today()->translatedFormat('d F Y') }}</p>
                </div>
                <span class="badge badge-gray">{{ $todayFollowUps->count() }} klien</span>
            </div>
            @if ($todayFollowUps->isEmpty())
                <x-empty-state icon="calendar" title="Tidak ada jadwal hari ini" description="Gunakan waktu untuk meninjau pipeline atau mengecek progres proyek." />
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($todayFollowUps as $client)
                        <a href="{{ route('clients.show', $client) }}" class="flex items-center gap-3 px-5 py-3 transition hover:bg-[#FAFBFC]">
                            <x-avatar :user="null" :name="$client->name" size="h-8 w-8" text="text-[10px]" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[12.5px] font-semibold text-ink">{{ $client->name }}</p>
                                <p class="truncate text-[10.5px] text-muted">{{ $client->company ?: 'Tanpa perusahaan' }}</p>
                            </div>
                            <x-status-badge type="client" :status="$client->status" />
                            <x-icon name="chevron-right" class="h-3.5 w-3.5 text-faint" />
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card overflow-hidden xl:col-span-6">
            <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                <div>
                    <h2 class="card-title">Pulse minggu ini</h2>
                    <p class="mt-0.5 text-[11px] text-muted">Ringkasan dari seluruh proyek.</p>
                </div>
                <a href="{{ route('projects.index') }}" class="btn-ghost btn-sm">
                    Proyek
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </div>
            <div class="grid grid-cols-3 divide-x divide-line-soft">
                <div class="p-4 sm:p-5">
                    <x-icon name="check-circle" class="h-5 w-5 text-faint" />
                    <p class="mt-3 text-[24px] font-semibold leading-none tabular-nums text-ink">{{ $weeklyDone }}</p>
                    <p class="mt-1.5 text-[10.5px] font-medium text-muted">Selesai minggu ini</p>
                </div>
                <div class="p-4 sm:p-5">
                    <x-icon name="clock" class="h-5 w-5 text-faint" />
                    <p class="mt-3 text-[24px] font-semibold leading-none tabular-nums text-ink">{{ $openTasks }}</p>
                    <p class="mt-1.5 text-[10.5px] font-medium text-muted">Tugas belum selesai</p>
                </div>
                <div class="p-4 sm:p-5">
                    <x-icon name="alert-triangle" class="h-5 w-5 text-[#AE2E24]" />
                    <p class="mt-3 text-[24px] font-semibold leading-none tabular-nums text-ink">{{ $blockedTasks }}</p>
                    <p class="mt-1.5 text-[10.5px] font-medium text-muted">Tugas terhambat</p>
                </div>
            </div>
            <div class="border-t border-line-soft bg-[#FAFBFC] px-5 py-3">
                <p class="flex items-center gap-1.5 text-[10.5px] leading-5 text-muted">
                    <x-icon name="sparkles" class="h-3.5 w-3.5 text-faint" />
                    Laporan mingguan dibuat otomatis dari pembaruan tugas — tanpa menulis manual.
                </p>
            </div>
        </section>
    </div>

    <section class="card">
        <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
            <div>
                <h2 class="card-title">Klien terbaru</h2>
                <p class="mt-0.5 text-[11px] text-muted">Aktivitas pipeline paling baru.</p>
            </div>
            <a href="{{ route('clients.index') }}" class="btn-ghost btn-sm">
                Semua klien
                <x-icon name="arrow-right" class="h-3.5 w-3.5" />
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-2.5">Klien</th>
                        <th class="px-5 py-2.5">Sumber</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="px-5 py-2.5">Follow-up berikutnya</th>
                        <th class="px-5 py-2.5"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentClients as $client)
                        <tr class="table-row">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2.5">
                                    <x-avatar :user="null" :name="$client->name" size="h-7 w-7" text="text-[9px]" />
                                    <div class="min-w-0">
                                        <p class="truncate text-[12px] font-semibold text-ink">{{ $client->name }}</p>
                                        <p class="truncate text-[10.5px] text-muted">{{ $client->company ?: 'Tanpa perusahaan' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3"><x-status-badge type="source" :status="$client->source" /></td>
                            <td class="px-5 py-3"><x-status-badge type="client" :status="$client->status" /></td>
                            <td class="px-5 py-3">
                                @if ($client->next_follow_up_date)
                                    <span class="text-[11.5px] {{ $client->isOverdue() ? 'font-semibold text-[#AE2E24]' : 'text-subtle' }}">
                                        {{ $client->next_follow_up_date->translatedFormat('d M Y') }}
                                    </span>
                                @else
                                    <span class="text-[11px] text-faint">Belum dijadwalkan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('clients.show', $client) }}" class="text-[11px] font-semibold text-brand-600 hover:text-brand-700">Buka</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="users" title="Belum ada klien" description="Mulai dengan menambahkan lead pertama Anda.">
                                    <a href="{{ route('clients.create') }}" class="btn-secondary btn-sm">Tambah klien</a>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
