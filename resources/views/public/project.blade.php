@extends('layouts.public')

@section('title', $project['name'].' — Progres Proyek')

@php
    $progress = max(0, min(100, (int) $project['progress_percent']));
    $circumference = 2 * M_PI * 54;
    $offset = $circumference * (1 - $progress / 100);
    $totalTasks = $project['phases']->sum(fn ($phase) => $phase['tasks']->count());
    $doneTasks = $project['phases']->sum(fn ($phase) => $phase['tasks']->where('status', 'Done')->count());
    $report = $project['report'];
    $revisions = $project['revisions'];
    $doneMilestones = $project['milestones']->where('is_completed', true)->count();
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <section class="relative overflow-hidden rounded-2xl bg-navy-900 p-6 text-white shadow-[0_16px_40px_rgba(11,27,58,0.25)] sm:p-8 lg:p-10">
        <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-brand-500/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-[#1D7F8C]/20 blur-3xl"></div>

        <div class="relative grid gap-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11.5px] font-semibold text-white/85">
                        <x-icon name="chart" class="h-3.5 w-3.5" />
                        Progres proyek
                    </span>
                    <span class="text-[11.5px] font-medium text-white/55">Diperbarui {{ $project['updated_at']->translatedFormat('d M Y, H:i') }} WIB</span>
                </div>

                <h1 class="mt-4 text-balance text-[32px] font-bold leading-[1.15] tracking-[-0.03em] text-white sm:text-[38px]">{{ $project['name'] }}</h1>

                @if ($project['description'])
                    <p class="mt-3 max-w-2xl text-[15px] leading-7 text-white/75">{{ $project['description'] }}</p>
                @endif

                <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3 text-[13px] font-medium text-white/80">
                    <span class="flex items-center gap-2">
                        <x-icon name="calendar" class="h-4 w-4 text-white/60" />
                        Mulai {{ $project['start_date']?->translatedFormat('d M Y') ?? '—' }}
                    </span>
                    <span class="flex items-center gap-2">
                        <x-icon name="flag" class="h-4 w-4 text-white/60" />
                        Target {{ $project['deadline']?->translatedFormat('d M Y') ?? '—' }}
                    </span>
                    <span class="flex items-center gap-2">
                        <x-icon name="list-checks" class="h-4 w-4 text-white/60" />
                        {{ $doneTasks }}/{{ $totalTasks }} tugas selesai
                    </span>
                </div>
            </div>

            <div class="flex items-center lg:pl-8">
                <div class="relative h-36 w-36 shrink-0 sm:h-40 sm:w-40" role="img" aria-label="Progres proyek {{ $progress }} persen">
                    <svg viewBox="0 0 128 128" class="h-36 w-36 -rotate-90 sm:h-40 sm:w-40">
                        <circle cx="64" cy="64" r="54" fill="none" stroke="rgba(255,255,255,0.14)" stroke-width="9" />
                        <circle
                            cx="64"
                            cy="64"
                            r="54"
                            fill="none"
                            stroke="#579DFF"
                            stroke-width="9"
                            stroke-linecap="round"
                            stroke-dasharray="{{ round($circumference, 2) }}"
                            stroke-dashoffset="{{ round($offset, 2) }}"
                        />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-[34px] font-bold leading-none tracking-[-0.03em] tabular-nums text-white">{{ $progress }}%</span>
                        <span class="mt-1.5 text-[10px] font-bold uppercase tracking-[0.12em] text-white/55">Selesai</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
        {{-- Main column --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Ringkasan proyek (collapsible agar daftar pekerjaan cepat tercapai) --}}
            <section class="public-card overflow-hidden">
                <details class="group border-b border-line-soft">
                    <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-4 transition hover:bg-[#F8FAFC] sm:px-6 [&::-webkit-details-marker]:hidden">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E9F2FF] text-[#0C66E4]">
                            <x-icon name="target" class="h-[18px] w-[18px]" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[16px] font-bold text-[#1E293B]">Tujuan proyek</span>
                            <span class="mt-0.5 block text-[13px] font-medium text-[#475569]">Sasaran yang ingin dicapai.</span>
                        </span>
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-[#475569] transition group-open:rotate-180" />
                    </summary>
                    <div class="px-5 pb-5 sm:px-6">
                        <p class="whitespace-pre-line text-[15px] leading-7 text-[#334155]">{{ $project['goal'] ?: 'Tujuan proyek belum diisi.' }}</p>
                    </div>
                </details>

                <details class="group">
                    <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-4 transition hover:bg-[#F8FAFC] sm:px-6 [&::-webkit-details-marker]:hidden">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#F3F0FF] text-[#5E4DB2]">
                            <x-icon name="layers" class="h-[18px] w-[18px]" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[16px] font-bold text-[#1E293B]">Ruang lingkup</span>
                            <span class="mt-0.5 block text-[13px] font-medium text-[#475569]">Pekerjaan yang termasuk dalam proyek.</span>
                        </span>
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-[#475569] transition group-open:rotate-180" />
                    </summary>
                    <div class="px-5 pb-5 sm:px-6">
                        <p class="whitespace-pre-line text-[15px] leading-7 text-[#334155]">{{ $project['in_scope'] ?: 'Rincian ruang lingkup belum diisi.' }}</p>
                    </div>
                </details>
            </section>

            {{-- Daftar pekerjaan --}}
            <section class="public-card overflow-hidden" id="daftar-pekerjaan">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-soft px-5 py-5 sm:px-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#DCFFF1] text-[#216E4E]">
                            <x-icon name="clipboard" class="h-[18px] w-[18px]" />
                        </span>
                        <div>
                            <h2 class="text-[17px] font-bold tracking-[-0.01em] text-[#1E293B]">Daftar Pekerjaan</h2>
                            <p class="mt-0.5 text-[13px] font-medium text-[#475569]">Dikelompokkan berdasarkan fase proyek.</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F1F5F9] px-3 py-1 text-[12.5px] font-bold text-[#475569]">
                        <x-icon name="list-checks" class="h-3.5 w-3.5" />
                        {{ $totalTasks }} tugas
                    </span>
                </div>

                @if ($project['phases']->isEmpty())
                    <div class="px-6 py-10 text-center text-[14.5px] text-[#475569]">Belum ada tugas yang ditambahkan.</div>
                @else
                    <div class="hidden border-b border-line-soft bg-[#F8FAFC] px-6 py-2.5 sm:grid sm:grid-cols-[minmax(0,1fr)_190px_150px] sm:gap-4">
                        <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#475569]">Tugas</span>
                        <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#475569]">PIC</span>
                        <span class="text-right text-[11px] font-bold uppercase tracking-[0.08em] text-[#475569]">Status</span>
                    </div>

                    <div class="divide-y divide-line-soft">
                        @foreach ($project['phases'] as $phase)
                            <div class="bg-[#F8FAFC] px-4 py-5 sm:bg-white sm:px-6">
                                <div class="mb-3 flex items-center gap-3">
                                    <h3 class="text-[12.5px] font-bold uppercase tracking-[0.08em] text-[#475569]">{{ $phase['label'] }}</h3>
                                    <span class="rounded-full bg-white px-2 py-0.5 text-[11.5px] font-bold text-[#475569] ring-1 ring-[#E2E8F0] sm:bg-[#F1F5F9] sm:ring-0">{{ $phase['tasks']->count() }} tugas</span>
                                    <span class="h-px flex-1 bg-[#E2E8F0]"></span>
                                </div>

                                <ul class="space-y-3 sm:space-y-0 sm:divide-y sm:divide-line-soft">
                                    @foreach ($phase['tasks'] as $task)
                                        <li class="flex flex-col gap-2.5 rounded-xl border border-line bg-white p-4 shadow-[0_1px_2px_rgba(9,30,66,0.04)] transition sm:grid sm:grid-cols-[minmax(0,1fr)_190px_150px] sm:items-center sm:gap-4 sm:rounded-none sm:border-0 sm:p-0 sm:py-3.5 sm:shadow-none sm:hover:bg-[#F8FAFC]">
                                            <div class="order-1 min-w-0 sm:order-none">
                                                <p class="text-[15.5px] font-bold leading-6 text-[#1E293B]">{{ $task['title'] }}</p>
                                            </div>

                                            <div class="order-3 flex min-w-0 items-center gap-2.5 sm:order-none">
                                                <x-avatar :name="$task['pic'] ?: '?'" size="h-8 w-8" text="text-[11px]" />
                                                <span class="min-w-0 truncate text-[14.5px] font-semibold leading-5 text-[#1E293B]">{{ $task['pic'] ?: 'Belum ada PIC' }}</span>
                                            </div>

                                            <div class="order-2 flex sm:order-none sm:justify-end">
                                                <x-task-status :status="$task['status']" />
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Revisi --}}
            <section class="public-card scroll-mt-6 overflow-hidden" id="revisi">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-soft px-5 py-5 sm:px-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#F3F0FF] text-[#5E4DB2]">
                            <x-icon name="message" class="h-[18px] w-[18px]" />
                        </span>
                        <div>
                            <h2 class="text-[17px] font-bold tracking-[-0.01em] text-[#1E293B]">Revisi</h2>
                            <p class="mt-0.5 text-[13px] font-medium text-[#475569]">Permintaan perubahan dan status penanganannya.</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F1F5F9] px-3 py-1 text-[12.5px] font-bold text-[#475569]">
                        <x-icon name="message" class="h-3.5 w-3.5" />
                        {{ $revisions->count() }} revisi
                    </span>
                </div>

                @if (session('revision_success'))
                    <div class="mx-5 mt-5 flex items-start gap-2 rounded-xl border border-[#BAF3DB] bg-[#DCFFF1] px-4 py-3 text-[14px] font-semibold leading-6 text-[#216E4E] sm:mx-6">
                        <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>{{ session('revision_success') }}</span>
                    </div>
                @endif

                <div class="divide-y divide-line-soft">
                    @forelse ($revisions as $revision)
                        <article class="px-5 py-5 sm:px-6">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="mt-0.5 inline-flex h-9 min-w-9 shrink-0 items-center justify-center rounded-lg bg-[#F1F5F9] px-2 text-[13px] font-bold tabular-nums text-[#475569]">#{{ $revision['number'] }}</span>
                                    <div class="min-w-0">
                                        <h3 class="text-[16px] font-bold leading-6 text-[#1E293B]">{{ $revision['title'] }}</h3>
                                        <p class="mt-1.5 text-[14.5px] leading-6 text-[#475569]">{{ $revision['description'] }}</p>
                                        <div class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[13px] font-medium text-[#475569]">
                                            @if ($revision['related'])
                                                <span class="inline-flex items-center gap-1.5">
                                                    <x-icon name="link" class="h-3.5 w-3.5" />
                                                    {{ $revision['related'] }}
                                                </span>
                                            @endif
                                            <span class="inline-flex items-center gap-1.5">
                                                <x-icon name="calendar" class="h-3.5 w-3.5" />
                                                Diajukan {{ $revision['submitted_at']?->translatedFormat('d M Y') ?? '—' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <x-revision-status :status="$revision['status']" />
                            </div>
                        </article>
                    @empty
                        <div class="px-5 py-8 sm:px-6">
                            <p class="text-[14.5px] leading-6 text-[#475569]">Belum ada revisi. Gunakan formulir di bawah untuk mengirim permintaan pertama.</p>
                        </div>
                    @endforelse
                </div>

                <div class="border-t border-line-soft bg-[#F8FAFC] px-5 py-6 sm:px-6">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E9F2FF] text-[#0C66E4]">
                            <x-icon name="send" class="h-[18px] w-[18px]" />
                        </span>
                        <div>
                            <h3 class="text-[16px] font-bold text-[#1E293B]">Ajukan revisi baru</h3>
                            <p class="mt-0.5 text-[13.5px] font-medium leading-6 text-[#475569]">Sampaikan perubahan yang dibutuhkan. Tim Gercep akan meninjau dan memperbarui statusnya.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('public.projects.revisions.store', $project['token']) }}" class="mt-5 space-y-4">
                        @csrf

                        <div>
                            <label for="revision_title" class="mb-1.5 block text-[13px] font-bold text-[#334155]">Judul revisi <span class="text-[#AE2E24]">*</span></label>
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
                                <p class="mt-1.5 flex items-center gap-1.5 text-[13px] font-medium text-[#AE2E24]"><x-icon name="alert-circle" class="h-3.5 w-3.5" />{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="revision_description" class="mb-1.5 block text-[13px] font-bold text-[#334155]">Deskripsi <span class="text-[#AE2E24]">*</span></label>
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
                                <p class="mt-1.5 flex items-center gap-1.5 text-[13px] font-medium text-[#AE2E24]"><x-icon name="alert-circle" class="h-3.5 w-3.5" />{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="revision_related" class="mb-1.5 block text-[13px] font-bold text-[#334155]">Terkait task/fase</label>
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
                                <p class="mt-1.5 flex items-center gap-1.5 text-[13px] font-medium text-[#AE2E24]"><x-icon name="alert-circle" class="h-3.5 w-3.5" />{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-3 border-t border-line-soft pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="flex items-start gap-1.5 text-[12.5px] font-medium leading-5 text-[#475569]">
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
            </section>
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-6 lg:col-span-1">
            <section class="public-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FFF7D6] text-[#7F5F01]">
                            <x-icon name="flag" class="h-[18px] w-[18px]" />
                        </span>
                        <h2 class="text-[16px] font-bold text-[#1E293B]">Timeline &amp; Milestone</h2>
                    </div>
                    <span class="rounded-full bg-[#F1F5F9] px-2.5 py-1 text-[11.5px] font-bold text-[#475569]">{{ $doneMilestones }}/{{ $project['milestones']->count() }}</span>
                </div>

                <div class="px-5 py-5 sm:px-6">
                    <div class="space-y-4">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E9F2FF] text-[#0C66E4]">
                                <x-icon name="calendar" class="h-[18px] w-[18px]" />
                            </span>
                            <div>
                                <p class="text-[11.5px] font-bold uppercase tracking-[0.08em] text-[#475569]">Mulai</p>
                                <p class="mt-0.5 text-[16px] font-bold leading-6 text-[#1E293B]">{{ $project['start_date']?->translatedFormat('d F Y') ?? 'Belum ditentukan' }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FFF7D6] text-[#7F5F01]">
                                <x-icon name="flag" class="h-[18px] w-[18px]" />
                            </span>
                            <div>
                                <p class="text-[11.5px] font-bold uppercase tracking-[0.08em] text-[#475569]">Target selesai</p>
                                <p class="mt-0.5 text-[16px] font-bold leading-6 text-[#1E293B]">{{ $project['deadline']?->translatedFormat('d F Y') ?? 'Belum ditentukan' }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-line-soft pt-5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-[12px] font-bold uppercase tracking-[0.08em] text-[#475569]">Milestone</h3>
                            <span class="text-[12px] font-semibold text-[#475569]">{{ $doneMilestones }} dari {{ $project['milestones']->count() }} selesai</span>
                        </div>

                        @if ($project['milestones']->isEmpty())
                            <p class="mt-3 text-[14px] leading-6 text-[#475569]">Belum ada milestone.</p>
                        @else
                            <ul class="mt-3 space-y-3.5">
                                @foreach ($project['milestones'] as $milestone)
                                    <li class="flex items-start gap-3">
                                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-md border {{ $milestone['is_completed'] ? 'border-[#BAF3DB] bg-[#DCFFF1] text-[#216E4E]' : 'border-[#E2E8F0] bg-white text-transparent' }}">
                                            <x-icon name="check" class="h-3.5 w-3.5" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-[14.5px] font-semibold leading-6 text-[#1E293B]">{{ $milestone['title'] }}</p>
                                            <p class="mt-0.5 text-[14px] font-semibold text-[#334155]">{{ $milestone['due_date']?->translatedFormat('d M Y') ?? 'Tanpa tanggal' }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </section>

            <section class="public-card p-5 sm:p-6">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#F1F5F9] text-[#475569]">
                        <x-icon name="refresh" class="h-[18px] w-[18px]" />
                    </span>
                    <h2 class="text-[16px] font-bold text-[#1E293B]">Pembaruan terakhir</h2>
                </div>
                <p class="mt-3 text-[16px] font-bold text-[#1E293B]">{{ $project['updated_at']->translatedFormat('d F Y') }}</p>
                <p class="mt-0.5 text-[13.5px] font-medium text-[#475569]">pukul {{ $project['updated_at']->translatedFormat('H:i') }} WIB</p>
                <p class="mt-4 flex items-start gap-1.5 border-t border-line-soft pt-3 text-[12.5px] font-medium leading-5 text-[#475569]">
                    <x-icon name="eye" class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                    Halaman ini hanya menampilkan informasi proyek yang dipublikasikan dan tidak dapat diubah oleh pengunjung.
                </p>
            </section>
        </aside>

        {{-- Laporan mingguan --}}
        <section class="public-card overflow-hidden lg:col-span-3">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-soft px-5 py-5 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#E9F2FF] text-[#0C66E4]">
                        <x-icon name="file-text" class="h-[18px] w-[18px]" />
                    </span>
                    <div>
                        <h2 class="text-[17px] font-bold tracking-[-0.01em] text-[#1E293B]">Laporan Mingguan</h2>
                        <div class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[13px] font-medium text-[#475569]">
                            <span>{{ $report['week_start']->translatedFormat('d M') }} – {{ $report['week_end']->translatedFormat('d M Y') }}</span>
                            <span class="inline-flex items-center gap-1">
                                <x-icon name="sparkles" class="h-3.5 w-3.5" />
                                Dibuat otomatis
                            </span>
                        </div>
                    </div>
                </div>
                <span class="rounded-full bg-[#F1F5F9] px-3 py-1 text-[12px] font-bold text-[#475569]">Otomatis</span>
            </div>

            <div class="grid gap-5 p-5 sm:p-6 lg:grid-cols-2">
                <div class="space-y-5">
                    <div class="rounded-xl border border-line bg-[#F8FAFC] p-4 sm:p-5">
                        <h3 class="flex items-center gap-2 text-[15px] font-bold text-[#216E4E]">
                            <x-icon name="check-circle" class="h-4 w-4" />
                            Selesai Minggu Ini
                        </h3>
                        @if ($report['done']->isEmpty())
                            <p class="mt-2.5 text-[13.5px] leading-6 text-[#475569]">Belum ada tugas selesai.</p>
                        @else
                            <ul class="mt-3 space-y-2">
                                @foreach ($report['done'] as $title)
                                    <li class="flex items-start gap-2 text-[14.5px] font-medium leading-6 text-[#334155]">
                                        <x-icon name="check" class="mt-1 h-3.5 w-3.5 shrink-0 text-[#216E4E]" />
                                        <span>{{ $title }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="rounded-xl border border-[#FFD5D2] bg-[#FFF5F4] p-4 sm:p-5">
                        <h3 class="flex items-center gap-2 text-[15px] font-bold text-[#AE2E24]">
                            <x-icon name="alert-triangle" class="h-4 w-4" />
                            Terhambat
                        </h3>
                        @if ($report['blocked']->isEmpty())
                            <p class="mt-2.5 text-[13.5px] leading-6 text-[#475569]">Tidak ada hambatan.</p>
                        @else
                            <ul class="mt-3 space-y-2">
                                @foreach ($report['blocked'] as $title)
                                    <li class="flex items-start gap-2 text-[14.5px] font-medium leading-6 text-[#334155]">
                                        <x-icon name="alert-triangle" class="mt-1 h-3.5 w-3.5 shrink-0 text-[#AE2E24]" />
                                        <span>{{ $title }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>

                <div class="space-y-5">
                    <div class="rounded-xl border border-line bg-[#F8FAFC] p-4 sm:p-5">
                        <h3 class="flex items-center gap-2 text-[15px] font-bold text-[#0C66E4]">
                            <x-icon name="play" class="h-4 w-4" />
                            Sedang Berjalan
                        </h3>
                        @if ($report['in_progress']->isEmpty())
                            <p class="mt-2.5 text-[13.5px] leading-6 text-[#475569]">Tidak ada tugas berjalan.</p>
                        @else
                            <ul class="mt-3 space-y-2">
                                @foreach ($report['in_progress'] as $title)
                                    <li class="flex items-start gap-2 text-[14.5px] font-medium leading-6 text-[#334155]">
                                        <x-icon name="play" class="mt-1 h-3.5 w-3.5 shrink-0 text-[#0C66E4]" />
                                        <span>{{ $title }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="rounded-xl border border-line bg-[#F8FAFC] p-4 sm:p-5">
                        <h3 class="flex items-center gap-2 text-[15px] font-bold text-[#5E4DB2]">
                            <x-icon name="flag" class="h-4 w-4" />
                            Rencana Minggu Depan
                        </h3>
                        @if ($report['plan']->isEmpty())
                            <p class="mt-2.5 text-[13.5px] leading-6 text-[#475569]">Belum ada rencana.</p>
                        @else
                            <ul class="mt-3 space-y-2">
                                @foreach ($report['plan'] as $title)
                                    <li class="flex items-start gap-2 text-[14.5px] font-medium leading-6 text-[#334155]">
                                        <x-icon name="flag" class="mt-1 h-3.5 w-3.5 shrink-0 text-[#5E4DB2]" />
                                        <span>{{ $title }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
