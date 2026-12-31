<?php

namespace App\Services;

use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class CalendarService
{
    /**
     * @return Collection<int, array{date: string, type: string, title: string, subtitle: string, url: string}>
     */
    public function forMonth(Carbon $month, ?Project $project = null, ?User $user = null): Collection
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $events = collect();

        $tasks = Task::query()
            ->with(['project:id,name', 'assignee:id,name'])
            ->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])
            ->when($project, fn ($query) => $query->where('project_id', $project->id))
            ->when(! $project && $user, fn ($query) => $query->visibleTo($user))
            ->when(! $project, fn ($query) => $query->whereHas('project', fn ($projectQuery) => $projectQuery->notArchived()))
            ->orderBy('due_date')
            ->get();

        foreach ($tasks as $task) {
            $events->push([
                'date' => $task->due_date->toDateString(),
                'type' => 'task',
                'title' => $task->title,
                'subtitle' => trim(($project ? '' : ($task->project?->name ?? '')).' · '.($task->assignee?->name ?? 'Tanpa PIC'), ' ·'),
                'url' => route('projects.show', $task->project_id).'#fase-'.$task->phase,
            ]);
        }

        $milestones = Milestone::query()
            ->with('project:id,name')
            ->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])
            ->when($project, fn ($query) => $query->where('project_id', $project->id))
            ->when(! $project && $user, fn ($query) => $query->whereHas('project', fn ($projectQuery) => $projectQuery->visibleTo($user)))
            ->when(! $project, fn ($query) => $query->whereHas('project', fn ($projectQuery) => $projectQuery->notArchived()))
            ->orderBy('due_date')
            ->get();

        foreach ($milestones as $milestone) {
            $events->push([
                'date' => $milestone->due_date->toDateString(),
                'type' => 'milestone',
                'title' => $milestone->title,
                'subtitle' => $project ? 'Milestone proyek' : ($milestone->project?->name ?? 'Milestone'),
                'url' => route('projects.show', $milestone->project_id),
            ]);
        }

        if (! $project) {
            $deadlines = Project::query()
                ->notArchived()
                ->when($user, fn ($query) => $query->visibleTo($user))
                ->whereBetween('deadline', [$start->toDateString(), $end->toDateString()])
                ->orderBy('deadline')
                ->get(['id', 'name', 'deadline']);

            foreach ($deadlines as $item) {
                $events->push([
                    'date' => $item->deadline->toDateString(),
                    'type' => 'deadline',
                    'title' => 'Deadline '.$item->name,
                    'subtitle' => 'Tenggat proyek',
                    'url' => route('projects.show', $item->id),
                ]);
            }
        }

        return $events->sortBy('date')->values();
    }
}
