@props(['task', 'showProject' => false, 'showAssignee' => false])

<div class="group flex items-center gap-3.5 rounded-xl px-3 py-2.5 transition-colors hover:bg-surface-hover/70 {{ $task->status === \App\Models\Task::STATUS_DONE ? 'is-done' : '' }}" data-task-row data-project="{{ $task->project_id }}">
    <x-task-check :task="$task" />
    <a href="{{ route('tasks.edit', $task) }}" class="min-w-0 flex-1 rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300">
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
