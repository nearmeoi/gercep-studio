@props([
    'lanes',
    'scope' => 'project',
    'showProject' => false,
    'reorderUrl' => null,
    'emptyMessage' => 'Belum ada tugas di kolom ini.',
])

<div
    x-data="kanbanBoard({ scope: @js($scope), reorderUrl: @js($reorderUrl) })"
    @dragstart="onDragStart($event)"
    @dragend="onDragEnd($event)"
    @dragover="onDragOver($event)"
    @dragleave="onDragLeave($event)"
    @drop="onDrop($event)"
>
    <div class="grid gap-4 xl:grid-cols-4" data-kanban-board data-kanban-scope="{{ $scope }}">
        @foreach ($lanes as $key => $lane)
            <section
                class="lane hue-{{ ['berjalan' => 2, 'ditinjau' => 4, 'done' => 3][$key] ?? 0 }} flex min-h-[260px] flex-col overflow-hidden transition-colors"
                data-kanban-lane="{{ $key }}"
                aria-label="Kolom {{ $lane['label'] }}"
            >
                <div class="flex items-center justify-between gap-3 px-4 pb-1 pt-3.5">
                    <div>
                        <h2 class="flex items-center gap-2 text-[13px] font-semibold text-ink">
                            <span class="h-2.5 w-2.5 rounded-full bg-[rgb(var(--module))]"></span>
                            {{ $lane['label'] }}
                        </h2>
                        <p class="mt-0.5 text-xs text-faint">{{ $lane['hint'] }}</p>
                    </div>
                    <span class="lane-count" data-kanban-count>{{ $lane['tasks']->count() }}</span>
                </div>

                <div class="flex-1 space-y-2.5 p-3" data-kanban-cards>
                    @foreach ($lane['tasks'] as $task)
                        <article
                            class="group cursor-grab rounded-xl bg-surface p-3 shadow-card transition hover:shadow-md active:cursor-grabbing"
                            draggable="true"
                            data-kanban-card
                            data-task-id="{{ $task->id }}"
                            data-sort-order="{{ $task->sort_order }}"
                            data-status="{{ $task->status }}"
                            data-title="{{ $task->title }}"
                            data-update-url="{{ route('tasks.status', $task) }}"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex min-w-0 items-start gap-1.5">
                                    <span class="mt-0.5 shrink-0 text-slate-300 transition-colors group-hover:text-brand-400" aria-hidden="true">
                                        <svg viewBox="0 0 6 16" class="h-4 w-1.5 fill-current">
                                            <circle cx="1" cy="2" r="1" /><circle cx="5" cy="2" r="1" />
                                            <circle cx="1" cy="8" r="1" /><circle cx="5" cy="8" r="1" />
                                            <circle cx="1" cy="14" r="1" /><circle cx="5" cy="14" r="1" />
                                        </svg>
                                    </span>
                                    <a href="{{ route('tasks.edit', $task) }}" draggable="false" class="text-[13px] font-semibold leading-5 text-ink hover:text-brand-600">{{ $task->title }}</a>
                                </div>
                                @if ($task->isOverdue())
                                    <span class="badge badge-red shrink-0"><x-icon name="alert-circle" class="h-2.5 w-2.5" />Telat</span>
                                @endif
                            </div>

                            <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-muted">
                                @if ($showProject && $task->project)
                                    <a href="{{ route('projects.show', $task->project) }}" draggable="false" class="badge badge-gray max-w-[170px] hover:text-ink" title="{{ $task->project->name }}">
                                        <x-icon name="folder" class="h-2.5 w-2.5 shrink-0" />
                                        <span class="truncate">{{ $task->project->name }}</span>
                                    </a>
                                @endif
                                <span class="badge">{{ \App\Models\Project::PHASE_SHORT[$task->phase] ?? $task->phase }}</span>
                                @if ($task->status === \App\Models\Task::STATUS_TERHAMBAT)
                                    <span class="badge badge-red" data-kanban-flag>Terhambat</span>
                                @endif
                                @if ($task->due_date)
                                    <span class="flex items-center gap-1"><x-icon name="calendar" class="h-3 w-3" />{{ $task->due_date->translatedFormat('d M') }}</span>
                                @endif
                            </div>

                            <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-line-soft pt-2.5">
                                <div class="flex min-w-0 items-center gap-1.5">
                                    @if ($task->assignee)
                                        <x-avatar :user="$task->assignee" size="h-5 w-5" text="text-[7px]" />
                                        <span class="truncate text-xs text-muted">{{ $task->assignee->name }}</span>
                                    @else
                                        <span class="text-xs text-faint">Tanpa PIC</span>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('tasks.status', $task) }}" class="kanban-status">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" onchange="this.form.submit()" data-kanban-status-select class="rounded-md border-0 bg-surface-hover px-1.5 py-1 text-xs font-semibold text-subtle" aria-label="Ubah status {{ $task->title }}">
                                        @foreach (\App\Models\Task::STATUSES as $value => $label)
                                            <option value="{{ $value }}" @selected($task->status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </div>
                        </article>
                    @endforeach

                    <div data-kanban-empty @class([
                        'flex flex-1 items-center justify-center rounded-lg border border-dashed border-line px-4 py-8 text-center',
                        'hidden' => $lane['tasks']->isNotEmpty(),
                    ])>
                        <p class="text-xs leading-5 text-faint">{{ $emptyMessage }}<br><span class="hidden sm:inline">Tarik kartu ke sini untuk memindahkan.</span></p>
                    </div>
                </div>
            </section>
        @endforeach
    </div>

    <p data-kanban-message role="status" aria-live="polite" class="mt-4 hidden rounded-lg bg-surface-hover px-3.5 py-2.5 text-xs font-medium"></p>
</div>

@once
    @push('scripts')
        <script>
            window.kanbanBoard = function (config = {}) {
                return {
                    scope: config.scope || 'project',
                    board: null,
                    message: null,
                    dragCard: null,
                    dragLane: null,
                    // Hanya papan satu proyek yang punya urutan; papan gabungan mengikuti urutan tiap proyek.
                    reorderUrl: config.reorderUrl || null,
                    marker: null,
                    busy: false,
                    messageTimer: null,

                    init() {
                        this.board = this.$el.querySelector('[data-kanban-board]');
                        this.message = this.$el.querySelector('[data-kanban-message]');
                    },

                    laneList(lane) {
                        return lane?.querySelector('[data-kanban-cards]') ?? null;
                    },

                    laneEmpty(lane) {
                        return lane?.querySelector('[data-kanban-empty]') ?? null;
                    },

                    setMessage(text, tone = 'success') {
                        if (!this.message) {
                            return;
                        }

                        clearTimeout(this.messageTimer);
                        this.message.textContent = text;
                        this.message.classList.remove('hidden', 'text-[#AE2E24]', 'text-emerald-700');
                        this.message.classList.add(tone === 'error' ? 'text-[#AE2E24]' : 'text-emerald-700');
                        this.messageTimer = setTimeout(() => this.message.classList.add('hidden'), 5000);
                    },

                    clearLaneHover() {
                        this.board?.querySelectorAll('[data-kanban-lane]').forEach((lane) => {
                            lane.classList.remove('ring-2', 'ring-brand-300', 'ring-inset', 'bg-brand-50/40');
                        });
                    },

                    refreshLane(lane) {
                        if (!lane) {
                            return;
                        }

                        const count = lane.querySelectorAll('[data-kanban-card]').length;
                        const counter = lane.querySelector('[data-kanban-count]');
                        const empty = this.laneEmpty(lane);

                        if (counter) {
                            counter.textContent = count;
                        }

                        empty?.classList.toggle('hidden', count > 0);
                    },

                    refreshSummary(project = null) {
                        const totalElement = document.querySelector('[data-kanban-total]');
                        const progressElement = document.querySelector('[data-kanban-progress]');
                        const doneLane = this.board?.querySelector('[data-kanban-lane="done"]');
                        const boardTotal = this.board?.querySelectorAll('[data-kanban-card]').length ?? 0;
                        const boardDone = doneLane?.querySelectorAll('[data-kanban-card]').length ?? 0;
                        const total = this.scope === 'all' ? boardTotal : (project?.task_count ?? boardTotal);
                        const done = this.scope === 'all' ? boardDone : (project?.done_count ?? boardDone);
                        const percent = this.scope === 'all'
                            ? (total === 0 ? 0 : Math.round((done / total) * 100))
                            : (project?.progress_percent ?? (total === 0 ? 0 : Math.round((done / total) * 100)));

                        if (totalElement) {
                            totalElement.textContent = `${total} tugas di papan ini`;
                        }

                        if (progressElement) {
                            progressElement.textContent = `${percent}% progres · ${done} selesai`;
                        }
                    },

                    applyStatus(card, status) {
                        card.dataset.status = status;

                        const select = card.querySelector('[data-kanban-status-select]');
                        const flag = card.querySelector('[data-kanban-flag]');

                        if (select) {
                            select.value = status;
                        }

                        if (flag) {
                            flag.classList.toggle('hidden', status !== 'terhambat');
                        }
                    },

                    insertByOrder(lane, card) {
                        const list = this.laneList(lane);

                        if (!list) {
                            return;
                        }

                        const order = Number(card.dataset.sortOrder ?? 0);
                        const id = Number(card.dataset.taskId ?? 0);
                        const before = [...list.querySelectorAll('[data-kanban-card]')].find((other) => {
                            const otherOrder = Number(other.dataset.sortOrder ?? 0);
                            const otherId = Number(other.dataset.taskId ?? 0);

                            return otherOrder > order || (otherOrder === order && otherId > id);
                        });

                        list.insertBefore(card, before ?? this.laneEmpty(lane) ?? null);
                    },

                    cardBelow(lane, y) {
                        return [...lane.querySelectorAll('[data-kanban-card]')].find((card) => {
                            const box = card.getBoundingClientRect();

                            return card !== this.dragCard && y < box.top + box.height / 2;
                        }) ?? this.laneEmpty(lane);
                    },

                    showMarker(lane, y) {
                        if (!this.marker) {
                            this.marker = document.createElement('div');
                            this.marker.className = 'drop-line';
                        }

                        this.laneList(lane).insertBefore(this.marker, this.cardBelow(lane, y));
                    },

                    async request(url, method, body) {
                        const response = await fetch(url, {
                            method,
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                            },
                            body: JSON.stringify(body),
                        });
                        const payload = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            throw new Error(payload.message ?? 'Perubahan gagal disimpan. Periksa koneksi, lalu coba lagi.');
                        }

                        return payload;
                    },

                    saveOrder(lane) {
                        const ids = [...lane.querySelectorAll('[data-kanban-card]')].map((card) => Number(card.dataset.taskId));

                        return this.request(this.reorderUrl, 'POST', { ids });
                    },

                    onDragStart(event) {
                        const card = event.target.closest?.('[data-kanban-card]');

                        if (!card || this.busy) {
                            event.preventDefault();
                            return;
                        }

                        this.dragCard = card;
                        this.dragLane = card.closest('[data-kanban-lane]');

                        event.dataTransfer.effectAllowed = 'move';
                        event.dataTransfer.setData('text/plain', card.dataset.taskId ?? '');

                        requestAnimationFrame(() => {
                            if (this.dragCard === card) {
                                card.classList.add('opacity-40');
                            }
                        });
                    },

                    onDragEnd() {
                        this.dragCard?.classList.remove('opacity-40');
                        this.dragCard = null;
                        this.dragLane = null;
                        this.marker?.remove();
                        this.clearLaneHover();
                    },

                    onDragOver(event) {
                        const lane = event.target.closest?.('[data-kanban-lane]');

                        if (!lane || !this.dragCard || this.busy) {
                            return;
                        }

                        event.preventDefault();
                        event.dataTransfer.dropEffect = 'move';

                        if (this.reorderUrl) {
                            this.showMarker(lane, event.clientY);
                        }

                        if (!lane.classList.contains('ring-brand-300')) {
                            this.clearLaneHover();
                            lane.classList.add('ring-2', 'ring-brand-300', 'ring-inset', 'bg-brand-50/40');
                        }
                    },

                    onDragLeave(event) {
                        const lane = event.target.closest?.('[data-kanban-lane]');
                        const related = event.relatedTarget;

                        if (lane && !(related instanceof Node && lane.contains(related))) {
                            lane.classList.remove('ring-2', 'ring-brand-300', 'ring-inset', 'bg-brand-50/40');
                        }
                    },

                    async onDrop(event) {
                        const lane = event.target.closest?.('[data-kanban-lane]');
                        const card = this.dragCard;

                        if (!lane || !card || this.busy) {
                            return;
                        }

                        event.preventDefault();
                        this.clearLaneHover();

                        const fromLane = this.dragLane;

                        const before = this.reorderUrl ? this.cardBelow(lane, event.clientY) : null;
                        const home = card.nextElementSibling === this.marker ? this.marker.nextElementSibling : card.nextElementSibling;

                        if (fromLane === lane) {
                            if (!this.reorderUrl || before === home) {
                                return;
                            }

                            this.busy = true;
                            this.laneList(lane).insertBefore(card, before);

                            try {
                                await this.saveOrder(lane);
                            } catch (error) {
                                this.laneList(lane).insertBefore(card, home);
                                this.setMessage(error.message, 'error');
                            } finally {
                                this.busy = false;
                            }

                            return;
                        }

                        const previousStatus = card.dataset.status;
                        const nextStatus = lane.dataset.kanbanLane === 'berjalan' ? 'berjalan' : lane.dataset.kanbanLane;
                        const updateUrl = card.dataset.updateUrl;
                        const title = card.dataset.title ?? 'Tugas';

                        if (!nextStatus || !updateUrl || previousStatus === nextStatus) {
                            return;
                        }

                        this.busy = true;
                        this.board?.setAttribute('aria-busy', 'true');

                        if (this.reorderUrl) {
                            this.laneList(lane).insertBefore(card, before);
                        } else {
                            this.insertByOrder(lane, card);
                        }

                        this.applyStatus(card, nextStatus);
                        this.refreshLane(fromLane);
                        this.refreshLane(lane);
                        this.refreshSummary();

                        try {
                            const payload = await this.request(updateUrl, 'PATCH', { status: nextStatus });

                            this.applyStatus(card, payload.task.status);
                            this.refreshSummary(payload.project);
                            this.setMessage(`"${title}" dipindah ke ${payload.task.status_label}.`);

                            if (this.reorderUrl) {
                                // Statusnya sudah tersimpan, jadi kartu tetap di sini walau urutannya gagal.
                                await this.saveOrder(lane).catch((error) => this.setMessage(error.message, 'error'));
                            }
                        } catch (error) {
                            this.laneList(fromLane).insertBefore(card, home);
                            this.applyStatus(card, previousStatus);
                            this.refreshLane(fromLane);
                            this.refreshLane(lane);
                            this.refreshSummary();
                            this.setMessage(error.message, 'error');
                        } finally {
                            this.busy = false;
                            this.board?.removeAttribute('aria-busy');
                        }
                    },
                };
            };
        </script>
    @endpush
@endonce
