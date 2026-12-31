@extends('layouts.public')

@section('title', $project['name'].' — Progres Proyek')

@php
    $progress = max(0, min(100, (int) $project['progress_percent']));

    $phases = $project['phases'];
    $totalTasks = $phases->sum(fn ($phase) => $phase['tasks']->count());
    $doneTasks = $phases->sum(fn ($phase) => $phase['tasks']->where('status', 'done')->count());

    $report = $project['report'];
    $revisions = $project['revisions'];
    $milestones = $project['milestones'];

    $taskStatuses = [
        'belum' => ['label' => 'Belum', 'class' => 'badge-gray'],
        'berjalan' => ['label' => 'Berjalan', 'class' => 'badge-blue'],
        'ditinjau' => ['label' => 'Ditinjau', 'class' => 'badge-purple'],
        'done' => ['label' => 'Selesai', 'class' => 'badge-green'],
        'terhambat' => ['label' => 'Tertunda', 'class' => 'badge-red'],
    ];

    $revisionStatuses = [
        'diajukan' => ['label' => 'Diajukan', 'class' => 'badge-yellow'],
        'diproses' => ['label' => 'Diproses', 'class' => 'badge-blue'],
        'selesai' => ['label' => 'Selesai', 'class' => 'badge-green'],
        'ditolak' => ['label' => 'Ditolak', 'class' => 'badge-red'],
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

    $waiting = $sortedMilestones->filter(fn ($milestone) => $milestone['is_completed'] && ! $milestone['approved_at'])->values();
    $isFinished = $project['is_finished'];
    $about = array_filter(['Tujuan' => $project['goal'], 'Yang dikerjakan' => $project['in_scope']]);
    $stepNames = ['analisis' => 'Analisis', 'desain' => 'Desain', 'development' => 'Pembuatan', 'pengujian' => 'Pengujian', 'deployment' => 'Serah terima'];

    $phone = preg_replace('/\D/', '', $project['contact']['phone']);
    $whatsapp = strlen($phone) >= 9 ? 'https://wa.me/'.preg_replace('/^0/', '62', $phone) : null;
    $email = $project['contact']['email'];

    $reportBlocks = [
        ['label' => 'Selesai Minggu Ini', 'items' => $report['done'], 'empty' => 'Belum ada yang selesai minggu ini.', 'hue' => 'hue-3', 'icon' => 'check-circle'],
        ['label' => 'Sedang Berjalan', 'items' => $report['in_progress'], 'empty' => 'Tidak ada tugas berjalan.', 'hue' => 'hue-2', 'icon' => 'play'],
        ['label' => 'Rencana Minggu Depan', 'items' => $report['plan'], 'empty' => 'Belum ada rencana.', 'hue' => 'hue-0', 'icon' => 'calendar'],
    ];

    if ($report['blocked']->isNotEmpty()) {
        $reportBlocks[] = ['label' => 'Tertunda', 'items' => $report['blocked'], 'empty' => '', 'hue' => 'hue-alert', 'icon' => 'alert-triangle'];
    }
@endphp

@section('content')
<div class="space-y-5">
    <section class="app-hero px-5 py-6 sm:px-8 sm:py-8">
        <img src="{{ asset('images/brand/logo-white.svg') }}" alt="" class="hero-mark">
        <div class="relative">
            <p class="hero-sub text-[13.5px] font-medium">Diperbarui {{ $updatedLabel }}</p>
            <h1 class="mt-1.5 text-balance break-words text-[28px] font-bold leading-[1.15] tracking-[-0.03em] text-white sm:text-[36px]">{{ $project['name'] }}</h1>
            @if ($project['description'])
                <p class="hero-sub mt-2 max-w-3xl whitespace-pre-line break-words text-[15px] leading-7">{{ $project['description'] }}</p>
            @endif

            <div class="mt-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
                <p class="text-[48px] font-bold leading-none tracking-[-0.04em] tabular-nums text-white sm:text-[56px]">{{ $progress }}%</p>
                <p class="hero-sub text-[14px] font-medium">{{ $doneTasks }} dari {{ $totalTasks }} tugas selesai</p>
            </div>
            <div class="mt-3 h-3 overflow-hidden rounded-full bg-white/20" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres proyek">
                <div class="h-full rounded-full bg-[#fff]" style="width: {{ $progress }}%"></div>
            </div>

            <div class="hero-sub mt-4 flex flex-wrap items-center gap-2 text-[13.5px] font-medium">
                @if ($project['start_date'])
                    <span class="rounded-full bg-white/15 px-3 py-1">Mulai <b class="font-semibold text-white">{{ $project['start_date']->translatedFormat('d M Y') }}</b></span>
                @endif
                @if ($deadline)
                    <span class="rounded-full bg-white/15 px-3 py-1">Target <b class="font-semibold text-white">{{ $deadline->translatedFormat('d M Y') }}</b></span>
                @endif
                @if ($isFinished)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#fff] px-3 py-1 font-semibold text-[#3F1199]"><x-icon name="check-circle" class="h-4 w-4" />Proyek selesai</span>
                @elseif ($project['is_paused'])
                    <span class="rounded-full bg-[#fff] px-3 py-1 font-semibold text-[#3F1199]">Sedang dijeda</span>
                @elseif ($deadlineLabel)
                    <span class="rounded-full bg-[#fff] px-3 py-1 font-semibold text-[#3F1199]">{{ $deadlineLabel }}</span>
                @endif
            </div>
        </div>
    </section>

    @if ($phases->isNotEmpty())
        <section class="public-card px-3 py-5 sm:px-6" aria-label="Fase proyek">
            <ol class="steps items-start">
                @foreach ($phases as $phase)
                    @php
                        $phaseFinished = $isFinished || $phase['tasks']->every(fn ($task) => $task['status'] === 'done');
                        $isNow = ! $isFinished && $phase['key'] === $currentPhaseKey;
                    @endphp
                    <li class="{{ $phaseFinished ? 'is-done' : '' }} {{ $isNow ? 'is-now' : '' }}" @if ($isNow) aria-current="step" @endif>
                        <span>@if ($phaseFinished)<x-icon name="check" class="h-4 w-4" />@else{{ $loop->iteration }}@endif</span>
                        <div class="text-center text-[11px] leading-4 sm:text-[13px]">{{ $stepNames[$phase['key']] ?? $phase['label'] }}</div>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if (session('approval_success'))
        <p class="flex items-center gap-2 rounded-2xl bg-success-soft px-5 py-4 text-[14.5px] font-semibold text-[var(--success-text)]" role="status"><x-icon name="check-circle" class="h-5 w-5 shrink-0" />{{ session('approval_success') }}</p>
    @endif

    @if ($waiting->isNotEmpty())
        <section class="public-card hue-0 hue-card scroll-mt-24 p-5 sm:p-6" id="persetujuan">
            <h2 class="text-[18px] font-bold tracking-[-0.01em] text-ink">Perlu tanggapan Anda</h2>
            <p class="mt-1 text-[14px] leading-6 text-subtle">Tahap ini sudah selesai kami kerjakan. Setujui bila sesuai, atau ajukan revisi.</p>
            <div class="mt-4 space-y-3">
                @foreach ($waiting as $milestone)
                    <div class="rounded-2xl bg-surface p-4 shadow-card">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="min-w-0 flex-1 basis-48 break-words text-[15px] font-semibold text-ink">{{ $milestone['title'] }}</p>
                            <a href="#form-revisi" class="btn-ghost" onclick="document.getElementById('form-revisi').open = true">Ajukan revisi</a>
                        </div>
                        <form method="POST" action="{{ route('public.projects.milestones.approve', [$project['token'], $milestone['id']]) }}" class="mt-2 flex flex-col gap-2 sm:flex-row">
                            @csrf
                            <input name="approver" type="text" maxlength="120" required class="input min-w-0 flex-1" placeholder="Nama Anda" aria-label="Nama Anda, menyetujui {{ $milestone['title'] }}">
                            <button type="submit" class="btn-primary shrink-0"><x-icon name="check" class="h-4 w-4" />Setujui tahap ini</button>
                        </form>
                    </div>
                @endforeach
                @foreach ($errors->getBag('approval')->all() as $message)
                    <p class="error-text">{{ $message }}</p>
                @endforeach
            </div>
        </section>
    @endif

    @if ($about)
        <section class="public-card p-5 sm:p-6">
            <h2 class="text-[18px] font-bold tracking-[-0.01em] text-ink">Tentang proyek</h2>
            <div class="mt-3 grid gap-x-10 gap-y-4 {{ count($about) > 1 ? 'md:grid-cols-2' : '' }}">
                @foreach ($about as $label => $text)
                    <div class="min-w-0">
                        <h3 class="section-label">{{ $label }}</h3>
                        <p class="mt-1 whitespace-pre-line break-words text-[14.5px] leading-7 text-subtle">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @unless ($isFinished && collect($reportBlocks)->every(fn ($block) => $block['items']->isEmpty()))
    <section>
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-1">
            <h2 class="text-[18px] font-bold tracking-[-0.01em] text-ink">Laporan Mingguan</h2>
            <p class="text-[13.5px] font-medium text-muted">{{ $report['week_start']->translatedFormat('d M') }} – {{ $report['week_end']->translatedFormat('d M Y') }}</p>
        </div>
        <div class="grid items-start gap-4 {{ count($reportBlocks) === 4 ? 'sm:grid-cols-2 xl:grid-cols-4' : 'md:grid-cols-3' }}">
            @foreach ($reportBlocks as $block)
                <div class="public-card {{ $block['hue'] }} hue-card p-5" @if ($block['items']->count() > 3) x-data="{ open: false }" @endif>
                    <div class="flex items-center justify-between gap-3 text-[rgb(var(--module))]">
                        <span class="text-[30px] font-bold leading-none tracking-[-0.03em] tabular-nums">{{ $block['items']->count() }}</span>
                        <x-icon :name="$block['icon']" class="h-5 w-5" />
                    </div>
                    <h3 class="mt-2 text-[14.5px] font-bold text-ink">{{ $block['label'] }}</h3>
                    @if ($block['items']->isEmpty())
                        <p class="mt-1.5 text-[14px] leading-6 text-muted">{{ $block['empty'] }}</p>
                    @else
                        <ul class="mt-2 space-y-1.5">
                            @foreach ($block['items'] as $title)
                                <li class="break-words text-[14px] leading-5 text-subtle" @if ($loop->iteration > 3) x-show="open" x-cloak @endif>{{ $title }}</li>
                            @endforeach
                        </ul>
                        @if ($block['items']->count() > 3)
                            <button type="button" @click="open = !open" :aria-expanded="open" class="mt-2 text-[13.5px] font-semibold text-[rgb(var(--module))] hover:underline" x-text="open ? 'Tutup' : 'Lihat semua'">Lihat semua</button>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    </section>
    @endunless

    <div class="grid gap-5 {{ $milestones->isNotEmpty() ? 'lg:grid-cols-3' : '' }} lg:items-start">
        <section class="public-card overflow-hidden lg:col-span-2" id="daftar-pekerjaan">
            <div class="flex items-center justify-between gap-3 px-5 pb-2 pt-5 sm:px-6">
                <h2 class="text-[18px] font-bold tracking-[-0.01em] text-ink">Daftar pekerjaan</h2>
                <span class="text-[13.5px] font-medium text-muted">{{ $totalTasks }} tugas</span>
            </div>
            @forelse ($phases as $phase)
                @php
                    $phaseTotal = $phase['tasks']->count();
                    $phaseDone = $phase['tasks']->where('status', 'done')->count();
                @endphp
                <details class="group border-t border-line-soft" @if ($phase['key'] === $currentPhaseKey) open @endif>
                    <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-4 transition hover:bg-surface-muted sm:px-6 [&::-webkit-details-marker]:hidden">
                        <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-faint transition group-open:rotate-90" />
                        <span class="min-w-0 flex-1 text-[15px] font-semibold text-ink">{{ $stepNames[$phase['key']] ?? $phase['label'] }}</span>
                        <span class="hidden h-1.5 w-24 overflow-hidden rounded-full bg-surface-hover sm:block" aria-hidden="true"><span class="block h-full rounded-full bg-brand-500" style="width: {{ (int) round($phaseDone / $phaseTotal * 100) }}%"></span></span>
                        <span class="shrink-0 text-[13.5px] font-medium tabular-nums text-muted">{{ $phaseDone }}/{{ $phaseTotal }}</span>
                    </summary>
                    <ul class="pb-3">
                        @foreach ($phase['tasks'] as $task)
                            @php $meta = $taskStatuses[$task['status']] ?? $taskStatuses['belum']; @endphp
                            <li class="flex items-center gap-3 px-5 py-2.5 sm:px-6">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $task['status'] === 'done' ? 'bg-brand-500 text-white' : 'border-2 border-line-strong text-transparent' }}"><x-icon name="check" class="h-3 w-3" stroke-width="3" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block break-words text-[14.5px] font-medium leading-5 {{ $task['status'] === 'done' ? 'text-muted' : 'text-ink' }}">{{ $task['title'] }}</span>
                                    @if ($task['pic'])<span class="block text-[13px] text-muted">{{ $task['pic'] }}</span>@endif
                                </span>
                                <span class="badge {{ $meta['class'] }} shrink-0">{{ $meta['label'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @empty
                <p class="px-5 pb-6 pt-2 text-[14px] text-muted sm:px-6">Pekerjaan sedang kami susun. Daftarnya akan tampil di sini.</p>
            @endforelse
        </section>

        @if ($milestones->isNotEmpty())
            <section class="public-card scroll-mt-24 p-5 sm:p-6" id="tahap">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-[18px] font-bold tracking-[-0.01em] text-ink">Tahap</h2>
                    <span class="text-[13.5px] font-medium text-muted">{{ $doneMilestones }}/{{ $milestones->count() }} selesai</span>
                </div>
                <ol class="mt-4">
                    @foreach ($sortedMilestones as $milestone)
                        @php $isNext = $loop->index === $nextMilestoneIndex; @endphp
                        <li class="history-item pb-5 last:pb-0">
                            <span class="relative z-[1] flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $milestone['is_completed'] ? 'bg-brand-500 text-white' : ($isNext ? 'bg-brand-50 text-brand-600 ring-2 ring-brand-500' : 'bg-surface-hover text-faint') }}"><x-icon :name="$milestone['is_completed'] ? 'check' : 'flag'" class="h-4 w-4" /></span>
                            <div class="min-w-0 pt-1">
                                <p class="break-words text-[14.5px] font-semibold leading-5 text-ink">{{ $milestone['title'] }}</p>
                                <p class="mt-0.5 text-[13.5px] text-muted">{{ $isNext ? 'Berikutnya, ' : '' }}{{ $milestone['due_date']?->translatedFormat('d M Y') ?? ($isNext ? 'tanggal menyusul' : 'Tanggal menyusul') }}</p>
                                @if ($milestone['approved_at'])
                                    <p class="mt-1 inline-flex items-center gap-1.5 text-[13.5px] font-semibold text-[var(--success-text)]"><x-icon name="check-circle" class="h-4 w-4" />Anda setujui {{ $milestone['approved_at']->translatedFormat('d M Y') }}</p>
                                @elseif ($milestone['is_completed'])
                                    <a href="#persetujuan" class="mt-1 inline-block text-[13.5px] font-semibold text-brand-600">Menunggu persetujuan Anda</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>

    <section class="public-card scroll-mt-24 overflow-hidden" id="revisi">
        <div class="flex items-center justify-between gap-3 px-5 py-5 sm:px-6">
            <h2 class="text-[18px] font-bold tracking-[-0.01em] text-ink">Revisi</h2>
            <span class="text-[13.5px] font-medium text-muted">{{ $revisions->count() }} revisi</span>
        </div>

        @if (session('revision_success'))
            <p class="mx-5 mb-4 flex items-start gap-2 rounded-xl bg-success-soft px-4 py-3 text-[14px] font-medium leading-6 text-[var(--success-text)] sm:mx-6" role="status"><x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />{{ session('revision_success') }}</p>
        @endif

        @foreach ($revisions as $revision)
            <article class="border-t border-line-soft px-5 py-4 sm:px-6">
                <div class="flex items-start justify-between gap-3">
                    <h3 class="min-w-0 break-words text-[15px] font-semibold leading-6 text-ink">{{ $revision['title'] }}</h3>
                    <span class="badge {{ $revisionStatuses[$revision['status']]['class'] ?? 'badge-gray' }} shrink-0">{{ $revisionStatuses[$revision['status']]['label'] ?? $revision['status'] }}</span>
                </div>
                <p class="text-[13px] text-muted">Diajukan {{ $revision['submitted_at']?->translatedFormat('d M Y') ?? '' }}</p>
                @if (mb_strlen($revision['description']) > 160)
                    <details class="group/revision mt-1.5">
                        <summary class="cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                            <span class="line-clamp-2 break-words text-[14px] leading-6 text-subtle group-open/revision:line-clamp-none">{{ $revision['description'] }}</span>
                            <span class="mt-1 inline-block text-[13.5px] font-semibold text-brand-600 group-open/revision:hidden">Selengkapnya</span>
                        </summary>
                    </details>
                @else
                    <p class="mt-1.5 whitespace-pre-line break-words text-[14px] leading-6 text-subtle">{{ $revision['description'] }}</p>
                @endif
            </article>
        @endforeach

        <details id="form-revisi" class="group scroll-mt-20 border-t border-line-soft" @if ($errors->any()) open @endif>
            <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-4 transition hover:bg-surface-muted sm:px-6 [&::-webkit-details-marker]:hidden">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-brand-500 text-white"><x-icon name="plus" class="h-5 w-5" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[15px] font-semibold text-ink">Ajukan revisi</span>
                    <span class="block text-[13.5px] text-muted">Ada yang ingin diubah? Tulis di sini, tim kami menindaklanjuti.</span>
                </span>
                <x-icon name="chevron-down" class="h-5 w-5 shrink-0 text-faint transition group-open:rotate-180" />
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
                        <label for="revision_related" class="mb-1.5 block text-[14px] font-semibold text-ink">Terkait bagian mana (opsional)</label>
                        <select id="revision_related" name="related" class="select py-2.5 text-[15px]">
                            <option value="">Umum</option>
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

    @if ($whatsapp || $email)
        <section class="public-card flex flex-wrap items-center gap-3 p-5 sm:p-6">
            <p class="min-w-0 flex-1 basis-52 text-[15px] font-semibold text-ink">Ada pertanyaan? Hubungi kami langsung.</p>
            @if ($whatsapp)<a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="btn-primary"><x-icon name="message" class="h-4 w-4" />WhatsApp</a>@endif
            @if ($email)<a href="mailto:{{ $email }}" class="btn-secondary"><x-icon name="mail" class="h-4 w-4" />Email</a>@endif
        </section>
    @endif
</div>
@endsection
