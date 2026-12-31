@props(['task'])

{{-- Satu ketuk untuk menyelesaikan tugas, ketuk lagi untuk membatalkan. Tanpa JavaScript tetap berfungsi sebagai form biasa. --}}
@php
    $done = $task->status === \App\Models\Task::STATUS_DONE;
    $previous = $done ? \App\Models\Task::STATUS_BERJALAN : $task->status;
@endphp
<form method="POST" action="{{ route('tasks.status', $task) }}" class="shrink-0" data-task-check data-previous="{{ $previous }}">
    @csrf
    @method('PATCH')
    <input type="hidden" name="status" value="{{ $done ? $previous : \App\Models\Task::STATUS_DONE }}">
    <button type="submit" class="task-check" aria-pressed="{{ $done ? 'true' : 'false' }}" aria-label="Selesai: {{ $task->title }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 12.5 4 4 8-9" pathLength="1" /></svg>
    </button>
</form>
