@extends('layouts.public')

@section('title', $project['name'].' — Progres Proyek')

@php
    $progress = max(0, min(100, (int) $project['progress_percent']));
    $circumference = 2 * M_PI * 54;
    $offset = $circumference * (1 - $progress / 100);

    $phases = $project['phases'];
    $totalTasks = $phases->sum(fn ($phase) => $phase['tasks']->count());
    $doneTasks = $phases->sum(fn ($phase) => $phase['tasks']->where('status', 'done')->count());

    $report = $project['report'];
    $revisions = $project['revisions'];
    $milestones = $project['milestones'];

    $taskStatuses = [
        'belum' => ['label' => 'Belum', 'class' => 'border-line bg-surface text-muted'],
        'berjalan' => ['label' => 'Berjalan', 'class' => 'border-line bg-surface text-subtle'],
        'ditinjau' => ['label' => 'Ditinjau', 'class' => 'border-line bg-surface text-subtle'],
        'done' => ['label' => 'Selesai', 'class' => 'border-line bg-surface text-subtle'],
        'terhambat' => ['label' => 'Tertunda', 'class' => 'border-[#FFD5D2] bg-[#FFFAFA] text-[#AE2E24]'],
    ];

    $revisionStatuses = [
        'diajukan' => 'Diajukan',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    $currentPhase = $phases->first(
        fn ($phase) => $phase['tasks']->contains(fn ($task) => $task['status'] !== 'done')
    );
    $currentPhaseKey = $currentPhase['key'] ?? null;

    $deadline = $project['deadline'];
    $daysToDeadline = $deadline
        ? (int) round(($deadline->copy()->startOfDay()->timestamp - today()->timestamp) / 86400)
        : null;

    if ($daysToDeadline === null) {
        $deadlineLabel = null;
    } elseif ($daysToDeadline > 0) {
        $deadlineLabel = $daysToDeadline.' hari lagi';
    } elseif ($daysToDeadline === 0) {
        $deadlineLabel = 'Target hari ini';
    } else {
        $deadlineLabel = 'Lewat '.abs($daysToDeadline).' hari';
    }

    $updatedSeconds = max(0, now()->timestamp - $project['updated_at']->timestamp);
    $updatedLabel = match (true) {
        $updatedSeconds < 60 => 'baru saja',
        $updatedSeconds < 3600 => intdiv($updatedSeconds, 60).' menit lalu',
        $updatedSeconds < 86400 => intdiv($updatedSeconds, 3600).' jam lalu',
        $updatedSeconds < 2592000 => intdiv($updatedSeconds, 86400).' hari lalu',
        default => $project['updated_at']->translatedFormat('d M Y'),
    };

    $sortedMilestones = $milestones
        ->sortBy(fn ($milestone) => $milestone['due_date']?->getTimestamp() ?? PHP_INT_MAX)
        ->values();
    $nextMilestoneIndex = $sortedMilestones->search(fn ($milestone) => ! $milestone['is_completed']);
    $doneMilestones = $milestones->where('is_completed', true)->count();

    $reportBlocks = [
        ['label' => 'Selesai Minggu Ini', 'items' => $report['done'], 'empty' => 'Belum ada tugas selesai.', 'danger' => false, 'hide_when_empty' => false],
        ['label' => 'Sedang Berjalan', 'items' => $report['in_progress'], 'empty' => 'Tidak ada tugas berjalan.', 'danger' => false, 'hide_when_empty' => false],
        ['label' => 'Rencana Minggu Depan', 'items' => $report['plan'], 'empty' => 'Belum ada rencana.', 'danger' => false, 'hide_when_empty' => false],
        ['label' => 'Tertunda', 'items' => $report['blocked'], 'empty' => 'Tidak ada hambatan.', 'danger' => true, 'hide_when_empty' => true],
    ];
@endphp

@section('content')
<div class="space-y-5 sm:space-y-6">
    {{-- Hero --}}
    <section class="app-hero relative overflow-hidden rounded-2xl px-5 py-5 text-white sm:px-7 sm:py-6 lg:px-8">
        <div class="hero-glow-a pointer-events-none absolute -right-12 -top-16 h-64 w-64 rounded-full blur-3xl"></div>
        <div class="hero-glow-b pointer-events-none absolute -bottom-24 left-1/3 h-52 w-52 rounded-full blur-3xl"></div>
        <svg class="pointer-events-none absolute right-0 top-0 h-full w-1/2 opacity-20" viewBox="0 0 400 200" fill="none" preserveAspectRatio="none" aria-hidden="true">
            <path d="M120 -20 C 180 60, 80 120, 210 220 L 420 220 L 420 -20 Z" fill="url(#public-hero-wave-grad)" />
            <defs>
                <linearGradient id="public-hero-wave-grad" x1="120" y1="0" x2="400" y2="200" gradientUnits="userSpaceOnUse">
                    <stop class="hero-wave-stop-a" stop-color="#79B8FF" />
                    <stop class="hero-wave-stop-b" offset="1" stop-color="#0748A6" stop-opacity="0" />
                </linearGradient>
            </defs>
        </svg>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <p class="hero-sub text-[13px] font-medium">Diperbarui {{ $updatedLabel }}</p>

                <h1 class="mt-1.5 text-balance text-[26px] font-bold leading-[1.15] tracking-[-0.03em] text-white sm:text-[30px]">{{ $project['name'] }}</h1>

                @if ($project['description'])
                    <p class="hero-sub mt-2 line-clamp-2 max-w-2xl break-words text-[14px] leading-6">{{ $project['description'] }}</p>
                @endif

                <div class="hero-sub mt-4 flex flex-wrap items-center gap-x-2 gap-y-2 text-[14px] font-medium">
                    <span>Mulai <span class="font-semibold text-white">{{ $project['start_date']?->translatedFormat('d M Y') ?? '—' }}</span></span>
                    <x-icon name="arrow-right" class="h-3.5 w-3.5 text-white/60" />
                    <span>Target <span class="font-semibold text-white">{{ $project['deadline']?->translatedFormat('d M Y') ?? '—' }}</span></span>

                    @if ($deadlineLabel)
                        <span class="ml-1 rounded-full border border-white/25 px-2.5 py-0.5 text-[13px] font-semibold text-white">
                            {{ $deadlineLabel }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex shrink-0 items-center sm:pl-4">
                <div class="relative h-28 w-28 sm:h-32 sm:w-32" role="img" aria-label="{{ $doneTasks }} dari {{ $totalTasks }} tugas selesai, {{ $progress }} persen">
                    <svg viewBox="0 0 128 128" class="h-full w-full -rotate-90">
                        <circle cx="64" cy="64" r="54" fill="none" stroke="rgba(255,255,255,0.18)" stroke-width="8" />
                        <circle
                            cx="64"
                            cy="64"
                            r="54"
                            fill="none"
                            style="stroke: var(--hero-icon)"
                            stroke-width="8"
                            stroke-linecap="round"
                            stroke-dasharray="{{ round($circumference, 2) }}"
                            stroke-dashoffset="{{ round($offset, 2) }}"
                        />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center px-3 text-center">
                        <span class="text-[17px] font-bold leading-none tracking-[-0.02em] tabular-nums text-white sm:text-[19px]">{{ $doneTasks }} dari {{ $totalTasks }}</span>
                        <span class="hero-sub mt-1 text-[13px] font-medium">tugas</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Laporan mingguan ringkas --}}
    <section class="public-card p-5 sm:p-6">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h2 class="text-[16px] font-bold tracking-[-0.01em] text-ink">Laporan Mingguan</h2>
            <p class="text-[13px] font-medium text-muted">{{ $report['week_start']->translatedFormat('d M') }} – {{ $report['week_end']->translatedFormat('d M Y') }}</p>
        </div>

        <div class="mt-4 grid gap-x-8 gap-y-5 sm:grid-cols-2">
            @foreach ($reportBlocks as $block)
                @continue($block['hide_when_empty'] && $block['items']->isEmpty())

                <div
                    class="border-t pt-3 {{ $block['danger'] ? 'border-[#FFD5D2]' : 'border-line-soft' }}"
                    @if ($block['items']->count() > 3) x-data="{ open: false }" @endif
                >
                    <h3 class="flex items-center gap-1.5 text-[13px] font-bold uppercase tracking-[0.08em] {{ $block['danger'] ? 'text-[#AE2E24]' : 'text-muted' }}">
                        @if ($block['danger'])
                            <x-icon name="alert-triangle" class="h-3.5 w-3.5" />
                        @endif
                        {{ $block['label'] }}
                    </h3>

                    @if ($block['items']->isEmpty())
                        <p class="mt-1.5 text-[14px] leading-6 text-muted">{{ $block['empty'] }}</p>
                    @else
                        <ul class="mt-1.5 space-y-1">
                            @foreach ($block['items'] as $title)
                                <li
                                    class="text-[14px] font-medium leading-6 text-subtle"
                                    @if ($loop->iteration > 3) x-show="open" x-cloak @endif
                                >{{ $title }}</li>
                            @endforeach
                        </ul>

                        @if ($block['items']->count() > 3)
                            <button
                                type="button"
                                @click="open = !open"
                                class="mt-1 text-[13px] font-semibold text-subtle underline decoration-line-strong underline-offset-2 hover:text-ink"
                                x-text="open ? 'Tutup' : 'Lihat semua'"
                            >Lihat semua</button>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- Daftar pekerjaan + milestone --}}
    <div class="grid gap-5 lg:grid-cols-3 lg:items-start lg:gap-6">
        <section class="public-card overflow-hidden lg:col-span-2" id="daftar-pekerjaan">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-soft px-5 py-4 sm:px-6">
                <div class="flex items-center gap-2.5">
                    <x-icon name="clipboard" class="h-[18px] w-[18px] shrink-0 text-faint" />
                    <h2 class="text-[16px] font-bold tracking-[-0.01em] text-ink">Daftar Pekerjaan</h2>
                </div>
                <span class="text-[13px] font-semibold text-muted">{{ $totalTasks }} tugas</span>
            </div>

            @if ($phases->isEmpty())
                <p class="px-5 py-8 text-[14px] text-muted sm:px-6">Belum ada tugas yang ditambahkan.</p>
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($phases as $phase)
                        @php
                            $phaseDone = $phase['tasks']->where('status', 'done')->count();
                            $phaseTotal = $phase['tasks']->count();
                        @endphp

                        <details class="group" @if ($phase['key'] === $currentPhaseKey) open @endif>
                            <summary class="flex cursor-pointer list-none items-center gap-2.5 px-5 py-3.5 transition hover:bg-surface-muted sm:px-6 [&::-webkit-details-marker]:hidden">
                                <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-faint transition group-open:rotate-90" />
                                <span class="min-w-0 flex-1 text-[14px] font-semibold leading-6 text-ink">{{ $phase['label'] }}</span>
                                <span class="shrink-0 text-[13px] font-semibold tabular-nums text-muted">{{ $phaseDone }}/{{ $phaseTotal }} selesai</span>
                            </summary>

                            <ul class="border-t border-line-soft">
                                @foreach ($phase['tasks'] as $task)
                                    @php $meta = $taskStatuses[$task['status']] ?? $taskStatuses['belum']; @endphp

                                    <li class="border-t border-line-soft first:border-t-0">
                                        <div class="grid gap-2 px-5 py-3 sm:grid-cols-[minmax(0,1fr)_160px_auto] sm:items-center sm:gap-4 sm:px-6">
                                            <p class="text-[14px] font-semibold leading-6 text-ink">{{ $task['title'] }}</p>

                                            <div class="flex items-center justify-between gap-3 sm:contents">
                                                <p class="min-w-0 truncate text-[14px] leading-6 text-subtle">{{ $task['pic'] ?: 'Belum ada PIC' }}</p>
                                                <span class="inline-flex items-center whitespace-nowrap rounded-full border px-2.5 py-0.5 text-[13px] font-semibold leading-5 sm:justify-self-end {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endforeach
                </div>
            @endif
        </section>

        <aside class="lg:sticky lg:top-24 lg:col-span-1 lg:self-start">
            <section class="public-card scroll-mt-24 overflow-hidden" id="tahap">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div class="flex items-center gap-2.5">
                        <x-icon name="flag" class="h-[18px] w-[18px] shrink-0 text-faint" />
                        <h2 class="text-[16px] font-bold tracking-[-0.01em] text-ink">Tahap</h2>
                    </div>
                    <span class="text-[13px] font-semibold text-muted">{{ $doneMilestones }}/{{ $milestones->count() }} selesai</span>
                </div>

                @if (session('approval_success'))
                    <p class="mx-5 mt-4 rounded-lg bg-success-soft px-4 py-3 text-[14px] font-medium leading-6 text-[var(--success-text)]" role="status">{{ session('approval_success') }}</p>
                @endif

                @if ($milestones->isEmpty())
                    <p class="px-5 py-5 text-[14px] leading-6 text-muted">Belum ada tahap yang dijadwalkan.</p>
                @else
                    <ul class="divide-y divide-line-soft">
                        @foreach ($sortedMilestones as $milestone)
                            @php
                                $isNext = $loop->index === $nextMilestoneIndex;
                                $due = $milestone['due_date'];
                                $daysLeft = $due ? (int) round(($due->copy()->startOfDay()->timestamp - today()->timestamp) / 86400) : null;
                            @endphp

                            <li class="px-5 py-3.5 {{ $isNext ? 'bg-surface-muted' : '' }}">
                                @if ($isNext)
                                    <p class="mb-1.5 text-[13px] font-bold uppercase tracking-[0.08em] text-muted">Berikutnya</p>
                                @endif

                                <div class="flex items-start gap-2.5">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border {{ $milestone['is_completed'] ? 'border-ink bg-ink text-surface' : 'border-line-strong text-transparent' }}">
                                        <x-icon name="check" class="h-3 w-3" />
                                    </span>

                                    <div class="min-w-0">
                                        <p class="text-[14px] font-semibold leading-6 {{ $milestone['is_completed'] ? 'text-muted' : 'text-ink' }}">{{ $milestone['title'] }}</p>

                                        <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[14px] leading-5 {{ $isNext ? 'text-subtle' : 'text-muted' }}">
                                            <span>{{ $due?->translatedFormat('d M Y') ?? 'Tanpa tanggal' }}</span>

                                            @if ($isNext && $daysLeft !== null)
                                                <span class="text-[13px] font-semibold">
                                                    @if ($daysLeft > 0)
                                                        {{ $daysLeft }} hari lagi
                                                    @elseif ($daysLeft === 0)
                                                        Hari ini
                                                    @else
                                                        Lewat {{ abs($daysLeft) }} hari
                                                    @endif
                                                </span>
                                            @endif
                                        </p>

                                        @if ($milestone['approved_at'])
                                            <p class="mt-1.5 inline-flex items-center gap-1.5 text-[13.5px] font-semibold text-[var(--success-text)]"><x-icon name="check-circle" class="h-4 w-4" />Anda setujui {{ $milestone['approved_at']->translatedFormat('d M Y') }}</p>
                                        @elseif ($milestone['is_completed'])
                                            <details class="mt-2" @if ($errors->getBag('approval')->isNotEmpty()) open @endif>
                                                <summary class="cursor-pointer text-[13.5px] font-semibold text-brand-600">Setujui tahap ini</summary>
                                                <form method="POST" action="{{ route('public.projects.milestones.approve', [$project['token'], $milestone['id']]) }}" class="mt-2.5 space-y-2">
                                                    @csrf
                                                    <p class="text-[13.5px] leading-5 text-muted">Dengan menyetujui, Anda menyatakan hasil tahap ini sudah sesuai. Bila belum, ajukan revisi di bawah.</p>
                                                    <input name="approver" type="text" maxlength="120" required class="input" placeholder="Nama Anda" aria-label="Nama Anda">
                                                    @foreach ($errors->getBag('approval')->all() as $message)
                                                        <p class="error-text">{{ $message }}</p>
                                                    @endforeach
                                                    <button type="submit" class="btn-primary w-full">Setujui</button>
                                                </form>
                                            </details>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </aside>
    </div>

    {{-- Revisi --}}
    <section class="public-card scroll-mt-24 overflow-hidden" id="revisi">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-soft px-5 py-4 sm:px-6">
            <div class="flex items-center gap-2.5">
                <x-icon name="message" class="h-[18px] w-[18px] shrink-0 text-faint" />
                <h2 class="text-[16px] font-bold tracking-[-0.01em] text-ink">Revisi</h2>
                <span class="text-[13px] font-semibold text-muted">{{ $revisions->count() }} revisi</span>
            </div>
        </div>

        @if (session('revision_success'))
            <div class="mx-5 mt-4 flex items-start gap-2 rounded-lg border border-line bg-surface-muted px-4 py-3 text-[14px] font-medium leading-6 text-ink sm:mx-6">
                <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0 text-muted" />
                <span>{{ session('revision_success') }}</span>
            </div>
        @endif

        <div class="divide-y divide-line-soft">
            @forelse ($revisions as $revision)
                <article class="px-5 py-4 sm:px-6">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="min-w-0 text-[15px] font-semibold leading-6 text-ink">{{ $revision['title'] }}</h3>
                        <span class="inline-flex shrink-0 items-center whitespace-nowrap rounded-full border border-line bg-surface px-2.5 py-0.5 text-[13px] font-semibold leading-5 text-subtle">{{ $revisionStatuses[$revision['status']] ?? $revision['status'] }}</span>
                    </div>

                    <p class="mt-0.5 text-[13px] font-medium text-muted">Diajukan {{ $revision['submitted_at']?->translatedFormat('d M Y') ?? '—' }}</p>

                    @if (mb_strlen($revision['description']) > 120)
                        <details
                            class="group/revision mt-1.5"
                            x-data="{ overflows: false }"
                            x-init="$nextTick(() => { const measure = () => { const text = $el.querySelector('[data-revision-text]'); overflows = text ? text.scrollHeight > text.clientHeight + 1 : false; }; measure(); if (document.fonts && document.fonts.ready) { document.fonts.ready.then(measure); } })"
                        >
                            <summary class="cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                                <p data-revision-text class="line-clamp-2 text-[14px] leading-6 text-subtle group-open/revision:line-clamp-none">{{ $revision['description'] }}</p>
                                <span x-show="overflows" x-cloak class="mt-1 inline-block text-[13px] font-semibold text-subtle underline decoration-line-strong underline-offset-2 hover:text-ink">
                                    <span class="group-open/revision:hidden">Selengkapnya</span>
                                    <span class="hidden group-open/revision:inline">Tutup</span>
                                </span>
                            </summary>
                        </details>
                    @else
                        <p class="mt-1.5 whitespace-pre-line text-[14px] leading-6 text-subtle">{{ $revision['description'] }}</p>
                    @endif
                </article>
            @empty
                <p class="px-5 py-6 text-[14px] leading-6 text-muted sm:px-6">Belum ada revisi. Gunakan tombol di bawah untuk mengirim permintaan pertama.</p>
            @endforelse
        </div>

        <details id="form-revisi" class="group border-t border-line-soft" @if ($errors->any()) open @endif>
            <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-4 transition hover:bg-surface-muted sm:px-6 [&::-webkit-details-marker]:hidden">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-line bg-surface text-muted">
                    <x-icon name="plus" class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[14px] font-semibold leading-5 text-ink">Ajukan revisi</span>
                    <span class="mt-0.5 block text-[13px] font-medium leading-5 text-muted">Sampaikan perubahan yang dibutuhkan.</span>
                </span>
                <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-faint transition group-open:rotate-180" />
            </summary>

            <div class="border-t border-line-soft bg-surface-muted px-5 py-5 sm:px-6">
                <form method="POST" action="{{ route('public.projects.revisions.store', $project['token']) }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="revision_title" class="mb-1.5 block text-[14px] font-semibold text-ink">Judul revisi <span class="text-[#AE2E24]">*</span></label>
                        <input
                            id="revision_title"
                            name="title"
                            type="text"
                            required
                            maxlength="160"
                            value="{{ old('title') }}"
                            class="input py-2.5 text-[15px]"
                            placeholder="Contoh: Tambahkan galeri foto menu"
                        >
                        @error('title')
                            <p class="mt-1.5 flex items-center gap-1.5 text-[14px] font-medium text-[#AE2E24]"><x-icon name="alert-circle" class="h-3.5 w-3.5" />{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="revision_description" class="mb-1.5 block text-[14px] font-semibold text-ink">Deskripsi <span class="text-[#AE2E24]">*</span></label>
                        <textarea
                            id="revision_description"
                            name="description"
                            required
                            maxlength="2000"
                            rows="4"
                            class="textarea min-h-[120px] py-2.5 text-[15px]"
                            placeholder="Jelaskan perubahan yang diinginkan, termasuk halaman atau bagian yang perlu disesuaikan."
                        >{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-1.5 flex items-center gap-1.5 text-[14px] font-medium text-[#AE2E24]"><x-icon name="alert-circle" class="h-3.5 w-3.5" />{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="revision_related" class="mb-1.5 block text-[14px] font-semibold text-ink">Terkait task/fase</label>
                        <select id="revision_related" name="related" class="select py-2.5 text-[15px]">
                            <option value="">Umum, tidak terkait task atau fase tertentu</option>
                            <optgroup label="Fase proyek">
                                @foreach ($project['revision_options']['phases'] as $phase)
                                    <option value="phase:{{ $phase['key'] }}" @selected(old('related') === 'phase:'.$phase['key'])>
                                        Fase {{ $phase['label'] }}
                                    </option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Tugas">
                                @foreach ($project['revision_options']['tasks'] as $task)
                                    <option value="task:{{ $task['id'] }}" @selected(old('related') === 'task:'.$task['id'])>
                                        {{ $task['title'] }} — {{ $task['phase'] }}
                                    </option>
                                @endforeach
                            </optgroup>
                        </select>
                        @error('related')
                            <p class="mt-1.5 flex items-center gap-1.5 text-[14px] font-medium text-[#AE2E24]"><x-icon name="alert-circle" class="h-3.5 w-3.5" />{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="flex items-start gap-1.5 text-[13px] font-medium leading-5 text-muted">
                            <x-icon name="shield" class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                            Revisi hanya dapat dikirim selama tautan publik aktif.
                        </p>
                        <button type="submit" class="btn-primary justify-center px-5 py-2.5 text-[14px]">
                            <x-icon name="send" class="h-4 w-4" />
                            Kirim revisi
                        </button>
                    </div>
                </form>
            </div>
        </details>
    </section>

    {{-- Tujuan & ruang lingkup --}}
    <section class="public-card overflow-hidden">
        <details class="group border-b border-line-soft">
            <summary class="flex cursor-pointer list-none items-center gap-2.5 px-5 py-4 transition hover:bg-surface-muted sm:px-6 [&::-webkit-details-marker]:hidden">
                <x-icon name="target" class="h-[18px] w-[18px] shrink-0 text-faint" />
                <span class="min-w-0 flex-1 text-[14px] font-semibold leading-6 text-ink">Tujuan proyek</span>
                <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-faint transition group-open:rotate-180" />
            </summary>
            <div class="px-5 pb-5 sm:px-6">
                <p class="whitespace-pre-line text-[14px] leading-7 text-subtle">{{ $project['goal'] ?: 'Tujuan proyek belum diisi.' }}</p>
            </div>
        </details>

        <details class="group">
            <summary class="flex cursor-pointer list-none items-center gap-2.5 px-5 py-4 transition hover:bg-surface-muted sm:px-6 [&::-webkit-details-marker]:hidden">
                <x-icon name="layers" class="h-[18px] w-[18px] shrink-0 text-faint" />
                <span class="min-w-0 flex-1 text-[14px] font-semibold leading-6 text-ink">Ruang lingkup</span>
                <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-faint transition group-open:rotate-180" />
            </summary>
            <div class="px-5 pb-5 sm:px-6">
                <p class="whitespace-pre-line text-[14px] leading-7 text-subtle">{{ $project['in_scope'] ?: 'Rincian ruang lingkup belum diisi.' }}</p>
            </div>
        </details>
    </section>
</div>
@endsection
