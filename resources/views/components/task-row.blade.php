@props(['task', 'showProject' => false, 'showAssignee' => false, 'sortable' => false])

<div class="group flex items-center gap-3.5 rounded-xl px-3 py-2.5 transition-colors hover:bg-surface-hover/70 {{ $task->status === \App\Models\Task::STATUS_DONE ? 'is-done' : '' }}" data-task-row data-project="{{ $task->project_id }}" @if ($sortable) data-task-id="{{ $task->id }}" :class="has({{ $task->id }}) && 'bg-brand-50'" @endif>
    @if ($sortable)
        {{-- Hanya untuk daftar tugas proyek: bisa ditarik dan dipilih massal. --}}
        <button type="button" class="task-grip" x-show="!on" data-task-grip title="Tarik untuk mengurutkan" aria-label="Urutkan {{ $task->title }}. Tarik, atau tekan panah atas dan bawah.">
            <svg viewBox="0 0 6 16" class="h-4 w-1.5 fill-current" aria-hidden="true"><circle cx="1" cy="3" r="1" /><circle cx="5" cy="3" r="1" /><circle cx="1" cy="8" r="1" /><circle cx="5" cy="8" r="1" /><circle cx="1" cy="13" r="1" /><circle cx="5" cy="13" r="1" /></svg>
        </button>
        <x-bulk.check :id="$task->id" :label="$task->title" class="-my-2.5 -ml-2 -mr-3" />
        <span x-show="!on"><x-task-check :task="$task" /></span>
    @else
        <x-task-check :task="$task" />
    @endif
    <a href="{{ route('tasks.edit', $task) }}" @if ($sortable) draggable="false" @click="pick($event, {{ $task->id }})" @endif class="min-w-0 flex-1 rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300">
        <span class="block text-[14px] font-medium leading-5 text-ink"><span class="task-title">{{ $task->title }}</span></span>
        @if ($showProject)
            <span class="task-meta mt-0.5 block truncate text-xs text-muted">{{ $task->project?->name }}</span>
        @endif
    </a>
    {{ $slot }}
    @if ($task->due_date)
        <span class="task-meta shrink-0 text-xs {{ $task->isOverdue() ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">{{ $task->due_date->isToday() ? 'Hari ini' : $task->due_date->translatedFormat('d M') }}</span>
    @endif
    @if ($showAssignee && $task->assignee)
        <span class="task-meta shrink-0" title="{{ $task->assignee->name }}"><x-avatar :user="$task->assignee" size="h-6 w-6" text="text-[9px]" /></span>
    @endif
</div>
