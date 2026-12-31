<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class WeeklyReportService
{
    /**
     * Build an automatic weekly report from task activity.
     *
     * @return array{
     *     week_start: Carbon,
     *     week_end: Carbon,
     *     next_week_start: Carbon,
     *     next_week_end: Carbon,
     *     done: Collection,
     *     in_progress: Collection,
     *     blocked: Collection,
     *     pending: Collection,
     *     plan: Collection,
     *     plan_is_fallback: bool
     * }
     */
    public function forWeek(Project $project, ?Carbon $week = null): array
    {
        $start = ($week ?? today())->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $end = $start->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
        $nextStart = $start->copy()->addWeek()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $nextEnd = $nextStart->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();

        $tasks = $project->tasks()->with('assignee:id,name')->get();

        $done = $tasks->filter(fn (Task $task) => $task->status === Task::STATUS_DONE
                && $task->completed_at !== null
                && $task->completed_at->betweenIncluded($start, $end))
            ->sortByDesc('completed_at')
            ->values();

        $pending = $tasks->where('status', '!=', Task::STATUS_DONE)
            ->sortBy(fn (Task $task) => $task->due_date?->timestamp ?? PHP_INT_MAX)
            ->values();

        $inProgress = $pending->whereIn('status', [Task::STATUS_BERJALAN, Task::STATUS_DITINJAU])->values();
        $blocked = $pending->where('status', Task::STATUS_TERHAMBAT)->values();

        $plan = $pending->filter(fn (Task $task) => $task->due_date !== null
                && $task->due_date->betweenIncluded($nextStart, $nextEnd))
            ->sortBy('due_date')
            ->values();

        $planIsFallback = false;

        if ($plan->isEmpty()) {
            $planIsFallback = true;
            $plan = $pending->filter(fn (Task $task) => $task->due_date === null || $task->due_date->gte($nextStart))
                ->sortBy(fn (Task $task) => $task->due_date?->timestamp ?? PHP_INT_MAX)
                ->take(6)
                ->values();
        }

        return [
            'week_start' => $start,
            'week_end' => $end,
            'next_week_start' => $nextStart,
            'next_week_end' => $nextEnd,
            'done' => $done,
            'in_progress' => $inProgress,
            'blocked' => $blocked,
            'pending' => $pending,
            'plan' => $plan,
            'plan_is_fallback' => $planIsFallback,
        ];
    }
}
