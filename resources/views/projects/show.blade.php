@extends('layouts.app')

@section('title', $project->name)
@section('section', 'Proyek')

@php
    $daysLeft = $project->deadline ? (int) round(today()->diffInDays($project->deadline, false)) : null;
@endphp

@section('content')
<x-bulk.scope :ids="$project->tasks->pluck('id')">
    <x-project-header :project="$project">
        <x-project-status :project="$project" />
        <a href="{{ route('projects.tasks.create', $project) }}" class="{{ $project->readyToFinish() ? 'btn-secondary' : 'btn-primary' }}"><x-icon name="plus" class="h-4 w-4" />Tugas</a>
        <x-more-menu>
            <a href="{{ route('projects.edit', $project) }}" class="menu-item"><x-icon name="pencil" class="h-4 w-4 text-faint" />Ubah proyek</a>
            @if ($project->status === \App\Models\Project::STATUS_BERJALAN)
                <form method="POST" action="{{ route('projects.status', $project) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="tertunda">
                    <button type="submit" class="menu-item"><x-icon name="clock" class="h-4 w-4 text-faint" />Tunda proyek</button>
                </form>
            @endif
            @if (auth()->user()->isAdmin())
                <form method="POST" action="{{ route('projects.archived.toggle', $project) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="menu-item">
                        <x-icon :name="$project->isArchived() ? 'refresh' : 'archive'" class="h-4 w-4 text-faint" />
                        {{ $project->isArchived() ? 'Kembalikan dari arsip' : 'Arsipkan proyek' }}
                    </button>
                </form>
                @if ($project->financeEntries()->exists())
                    <p class="px-3 py-2 text-xs leading-5 text-muted">Proyek ini punya transaksi keuangan, jadi hanya bisa diarsipkan.</p>
                @else
                    <x-confirm-form
                        :action="route('projects.destroy', $project)"
                        title="Hapus proyek ini?"
                        :description="'Proyek '.$project->name.' beserta seluruh tugas dan tahapnya akan dihapus permanen. Tautan publik otomatis tidak berlaku.'"
                        label="Hapus permanen"
                        class="menu-item text-[var(--danger-text)]"
                        style="display: flex"
                    />
                @endif
            @endif
        </x-more-menu>
    </x-project-header>

    <x-project-tabs :project="$project" />

    @php $about = array_filter(['Deskripsi' => $project->description, 'Tujuan' => $project->goal, 'Termasuk lingkup' => $project->in_scope, 'Di luar lingkup (internal)' => $project->out_of_scope]); @endphp
    @if ($about)
        <section class="card p-5" id="tentang" x-data="{ full: false, long: false }" x-init="$nextTick(() => long = [...$el.querySelectorAll('[data-about]')].some((text) => text.offsetParent === null || text.scrollHeight > text.clientHeight + 1))">
            <div class="flex items-center justify-between gap-3">
                <h2 class="card-title">Tentang proyek</h2>
                <button type="button" class="text-[13.5px] font-semibold text-brand-600 hover:text-brand-700" x-show="long" x-cloak @click="full = !full" :aria-expanded="full" x-text="full ? 'Ringkas' : 'Selengkapnya'"></button>
            </div>
            <div class="mt-3 grid gap-x-8 gap-y-4 {{ ['', '', 'sm:grid-cols-2', 'sm:grid-cols-2 lg:grid-cols-3', 'sm:grid-cols-2 xl:grid-cols-4'][count($about)] }}">
                @foreach ($about as $label => $text)
                    {{-- Di HP cukup dua yang pertama, supaya daftar tugas tidak terdorong jauh. --}}
                    <div class="min-w-0" @if ($loop->index > 1) :class="full || 'max-sm:hidden'" @endif>
                        <p class="section-label">{{ $label }}</p>
                        <p class="prose-lite mt-1 line-clamp-2 break-words sm:line-clamp-3" data-about :class="full && '!line-clamp-none'">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @else
        <a href="{{ route('projects.edit', $project) }}" class="flex items-center gap-2 rounded-2xl border border-dashed border-line-strong px-5 py-3.5 text-[13.5px] font-semibold text-muted hover:border-brand-400 hover:text-brand-600"><x-icon name="pencil" class="h-4 w-4" />Tulis tentang proyek ini: tujuan dan lingkupnya</a>
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-12">
        <div class="space-y-3 lg:col-span-8">
            @if ($totalTasks > 0)
                <x-bulk.toolbar>
                    <p class="px-1 text-[13px] text-muted" x-text="on ? 'Ketuk tugas yang ingin diubah' : 'Tarik titik di kiri tugas untuk mengurutkan'">Tarik titik di kiri tugas untuk mengurutkan</p>
                </x-bulk.toolbar>
            @endif
            <div class="space-y-3" data-tour="project-tasks" data-task-sort="{{ route('projects.tasks.reorder', $project) }}">
                @php $firstOpen = collect($phaseStats)->first(fn ($phase) => $phase['total'] > 0 && $phase['percent'] < 100)['key'] ?? null; @endphp
                @foreach ($phaseStats as $phase)
                    {{-- Hanya fase yang sedang dikerjakan yang terbuka, supaya halaman tidak penuh. --}}
                    <section
                        class="card scroll-mt-20 p-2"
                        id="fase-{{ $phase['key'] }}"
                        data-task-group
                        data-phase="{{ $phase['key'] }}"
                        x-effect="if (on) open = true"
                        x-data="{ open: {{ $phase['key'] === $firstOpen || ($firstOpen === null && $loop->first) ? 'true' : 'false' }} || location.hash === '#fase-{{ $phase['key'] }}' }"
                        @hashchange.window="if (location.hash === '#fase-{{ $phase['key'] }}') open = true"
                    >
                        <button type="button" class="group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300" @click="open = !open" :aria-expanded="open">
                            <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-faint transition duration-300 ease-spring" x-bind:class="open ? 'rotate-90' : ''" />
                            <h2 class="card-title flex-1">{{ $phase['label'] }}</h2>
                            <span class="when-all-done items-center text-[var(--success-text)]"><x-icon name="check-circle" class="h-4 w-4" /></span>
                            <span class="text-[13px] tabular-nums text-muted">
                                <span data-group-count>{{ $phase['total'] > 0 ? $phase['done'].'/'.$phase['total'] : 'Kosong' }}</span>
                            </span>
                        </button>
                        <div x-show="open" x-transition.opacity.duration.200ms>
                            <div data-task-list>
                            @foreach ($phase['tasks'] as $task)
                                <x-task-row :task="$task" show-assignee sortable>
                                    <form method="POST" action="{{ route('tasks.status', $task) }}" class="{{ in_array($task->status, ['belum', 'done'], true) ? 'reveal' : '' }} hidden shrink-0 sm:block">
                                        @csrf
                                        @method('PATCH')
                                        <select
                                            name="status"
                                            data-task-status
                                            onchange="this.form.submit()"
                                            aria-label="Status tugas {{ $task->title }}"
                                            class="cursor-pointer appearance-none rounded-lg border-0 bg-none px-2.5 py-1 text-center text-xs font-semibold focus:ring-2 focus:ring-brand-300 {{ ['berjalan' => 'badge-blue', 'ditinjau' => 'badge-purple', 'terhambat' => 'badge-red'][$task->status] ?? 'bg-surface-hover text-muted' }}"
                                        >
                                            @foreach (\App\Models\Task::STATUSES as $key => $label)
                                                <option value="{{ $key }}" @selected($task->status === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </x-task-row>
                            @endforeach
                            </div>
                            <a href="{{ route('projects.tasks.create', ['project' => $project, 'phase' => $phase['key']]) }}" class="menu-item text-muted">
                                <x-icon name="plus" class="mr-1 h-4 w-4" />Tambah tugas
                            </a>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>

        <div class="space-y-3 lg:col-span-4">
            <section class="card p-5" data-project-progress="{{ $project->id }}">
                <div class="flex items-baseline justify-between gap-3">
                    <p class="text-[40px] font-bold leading-none tracking-[-0.04em] tabular-nums text-ink" data-progress-label>{{ $project->progress_percent }}%</p>
                    <p class="text-[13.5px] text-muted"><span class="font-semibold text-ink" data-progress-tasks>{{ $doneTasks }}/{{ $totalTasks }}</span> tugas</p>
                </div>
                <x-progress-bar :value="$project->progress_percent" height="h-2" class="mt-4" />
                <p class="mt-3 text-[13.5px] {{ $daysLeft !== null && $daysLeft < 0 && $project->status !== 'selesai' ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">
                    @if ($project->status === 'selesai')
                        Proyek selesai
                    @elseif ($daysLeft === null)
                        Belum ada deadline
                    @elseif ($daysLeft < 0)
                        Lewat {{ abs($daysLeft) }} hari dari deadline
                    @elseif ($daysLeft === 0)
                        Deadline hari ini
                    @else
                        {{ $daysLeft }} hari lagi menuju deadline
                    @endif
                </p>
            </section>

            <x-fold title="Bagikan ke klien" :hint="$project->isPublic() ? 'Aktif' : null" data-tour="project-share">
                <div class="space-y-3" x-data="{ copied: false }">
                    @if ($project->isPublic())
                        <div class="flex items-center gap-2">
                            <input type="text" readonly value="{{ $project->public_url }}" class="input h-8 bg-[#FAFBFC] font-mono text-xs text-muted" onclick="this.select()">
                            <button
                                type="button"
                                class="btn-secondary btn-sm shrink-0"
                                data-url="{{ $project->public_url }}"
                                @click="navigator.clipboard.writeText($el.dataset.url).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                            >
                                <x-icon name="copy" class="h-3 w-3" />
                                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>
                        </div>
                        <a href="{{ $project->public_url }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:text-brand-700">
                            <x-icon name="external-link" class="h-3 w-3" />
                            Buka halaman publik
                        </a>
                    @else
                        <p class="text-xs leading-5 text-muted">
                            Aktifkan tautan agar klien dapat memantau progres. Data internal tidak akan pernah ditampilkan.
                        </p>
                    @endif

                    <div class="flex flex-wrap items-center gap-2 border-t border-line-soft pt-3">
                        <form method="POST" action="{{ route('projects.public.toggle', $project) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="{{ $project->isPublic() ? 'btn-danger-soft btn-sm' : 'btn-primary btn-sm' }}">
                                <x-icon :name="$project->isPublic() ? 'eye-off' : 'eye'" class="h-3.5 w-3.5" />
                                {{ $project->isPublic() ? 'Nonaktifkan' : 'Aktifkan tautan' }}
                            </button>
                        </form>
                        @if ($project->public_token)
                            <form method="POST" action="{{ route('projects.public.regenerate', $project) }}" onsubmit="return confirm('Buat tautan publik baru? Tautan lama langsung tidak berlaku.')">
                                @csrf
                                <button type="submit" class="btn-secondary btn-sm">
                                    <x-icon name="refresh" class="h-3.5 w-3.5" />
                                    Ganti tautan
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </x-fold>

            <x-project-stages :project="$project" />

            @if ($project->revisions->isNotEmpty())
            <section class="card scroll-mt-24" id="revisi">
                <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                    <div>
                        <h2 class="card-title">Revisi</h2>
                        <p class="mt-0.5 text-xs text-muted">Permintaan perubahan dari halaman publik.</p>
                    </div>
                    <span class="badge badge-gray">{{ $project->revisions->count() }}</span>
                </div>
                <div class="px-5 py-4">
                        <div class="space-y-4">
                            @foreach ($project->revisions as $revision)
                                <div class="rounded-lg border border-line p-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="flex flex-wrap items-center gap-x-2 text-xs font-medium text-muted">
                                                <span>#{{ $revision->number }}</span>
                                                <span>{{ $revision->submitted_at?->translatedFormat('d M Y') }}</span>
                                            </p>
                                            <p class="mt-1 text-[13.5px] font-semibold leading-5 text-ink">{{ $revision->title }}</p>
                                        </div>
                                        <x-revision-status :status="$revision->status" class="shrink-0" />
                                    </div>
                                    <p class="mt-1.5 text-xs leading-5 text-muted">{{ $revision->description }}</p>
                                    @if ($revision->related_label)
                                        <p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-subtle">
                                            <x-icon name="link" class="h-3 w-3" />
                                            {{ $revision->related_label }}
                                        </p>
                                    @endif
                                    @if ($revision->response_note)
                                        <div class="mt-2 rounded-md bg-[#FAFBFC] p-2.5">
                                            <p class="text-xs font-medium text-muted">Respons internal</p>
                                            <p class="mt-0.5 text-xs leading-5 text-subtle">{{ $revision->response_note }}</p>
                                            @if ($revision->responder)
                                                <p class="mt-1 text-xs text-faint">{{ $revision->responder->name }} — {{ $revision->responded_at?->translatedFormat('d M Y, H:i') }}</p>
                                            @endif
                                        </div>
                                    @endif
                                    <details class="mt-2">
                                        <summary class="cursor-pointer text-xs font-semibold text-brand-600 hover:text-brand-700">Perbarui status &amp; respons</summary>
                                        <form method="POST" action="{{ route('revisions.update', $revision) }}" class="mt-2 space-y-2">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="select h-8 text-xs">
                                                @foreach (\App\Models\Revision::STATUSES as $value => $label)
                                                    <option value="{{ $value }}" @selected(old('status', $revision->status) === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <textarea name="response_note" rows="2" maxlength="2000" class="textarea min-h-[64px] text-xs" placeholder="Catatan respons untuk tim internal...">{{ old('response_note', $revision->response_note) }}</textarea>
                                            @error('status')<p class="text-xs font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                                            @error('response_note')<p class="text-xs font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                                            <button type="submit" class="btn-secondary btn-sm">
                                                <x-icon name="check" class="h-3 w-3" />
                                                Simpan
                                            </button>
                                        </form>
                                    </details>
                                </div>
                            @endforeach
                        </div>
                </div>
            </section>
            @endif

            <x-fold title="Detail">
                <dl class="space-y-3 text-[13.5px]">
                    @if ($project->is_conversion)
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Asal</dt>
                            <dd class="font-medium text-ink">Dari Deal</dd>
                        </div>
                    @endif
                    @if ($project->isReferralProject())
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Sumber klien</dt>
                            <dd class="font-medium text-ink">Referral</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Perujuk</dt>
                            <dd class="text-right font-medium text-ink">{{ $project->client->referred_by ?: '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Penerima komisi</dt>
                            <dd class="text-right font-medium text-ink">{{ $project->client->commission_eligible_to ?: '—' }}</dd>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Project Manager</dt>
                        <dd class="text-right font-medium text-ink">{{ $project->manager?->name ?? 'Belum ditentukan' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Dibuat oleh</dt>
                        <dd class="font-medium text-ink">{{ $project->creator?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Dibuat pada</dt>
                        <dd class="font-medium text-ink">{{ $project->created_at->translatedFormat('d M Y') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Terakhir diperbarui</dt>
                        <dd class="font-medium text-ink">{{ $project->updated_at->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Anggota terlibat</dt>
                        <dd class="font-medium text-ink"><a href="{{ route('projects.team', $project) }}" class="text-brand-600 hover:text-brand-700">{{ $members->count() }} orang</a></dd>
                    </div>
                </dl>
            </x-fold>
        </div>
    </div>

    <x-bulk.bar :action="route('projects.tasks.bulk', $project)" noun="tugas">
        <button type="button" class="btn-primary" @click="ask = 'ubah'">Ubah</button>
        @if (auth()->user()->isAdmin())
            <button type="button" class="btn-secondary" @click="ask = 'hapus'" aria-label="Hapus"><x-icon name="trash" class="h-4 w-4 text-[var(--danger-text)]" /><span class="hidden sm:inline">Hapus</span></button>
        @endif
        <x-slot:dialogs>
            <x-bulk.dialog name="ubah" title="Ubah" noun="tugas" submit="Simpan">
                <x-bulk.choices name="status" label="Status" :options="['' => 'Tetap'] + \App\Models\Task::STATUSES" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="bulk-assignee" class="label">Penanggung jawab</label>
                        <select id="bulk-assignee" name="assignee" class="select">
                            <option value="">Tetap</option>
                            <option value="0">Belum ditentukan</option>
                            @foreach ($assignees as $assignee)<option value="{{ $assignee->id }}">{{ $assignee->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="bulk-due" class="label">Tenggat (kosongkan bila tetap)</label>
                        <input id="bulk-due" name="due_date" type="date" class="input tabular-nums">
                    </div>
                </div>
            </x-bulk.dialog>
            @if (auth()->user()->isAdmin())
                <x-bulk.dialog name="hapus" title="Hapus" noun="tugas" submit="Hapus" danger description="Terhapus permanen dan progres proyek dihitung ulang." />
            @endif
        </x-slot:dialogs>
    </x-bulk.bar>
</x-bulk.scope>
@endsection

@push('scripts')
    <script defer src="{{ asset('js/task-sort.js') }}?v={{ @filemtime(public_path('js/task-sort.js')) }}"></script>
@endpush
