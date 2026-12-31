<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectBoardController extends Controller
{
    public function kanban(Project $project): View
    {
        $this->authorize('view', $project);

        $project->load([
            'client',
            'tasks' => fn ($query) => $query->with('assignee')->orderBy('sort_order')->orderBy('id'),
        ]);

        return view('projects.kanban', [
            'project' => $project,
            'lanes' => $this->lanes($project->tasks),
        ]);
    }

    public function all(Request $request): View
    {
        $this->authorize('viewAny', Project::class);
        $this->authorize('viewAny', Task::class);

        $user = $request->user();

        $projects = Project::query()
            ->visibleTo($user)
            ->notArchived()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->filter(fn (Project $project): bool => Gate::forUser($user)->allows('view', $project))
            ->values();

        $projectIds = $projects->pluck('id');

        $filters = $request->validate([
            'project_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $tasks = Task::query()
            ->with(['project:id,name', 'assignee:id,name'])
            ->whereIn('project_id', $projectIds)
            ->when($filters['project_id'] ?? null, fn ($query, $projectId) => $query->where('project_id', $projectId))
            ->when($request->boolean('mine'), fn ($query) => $query->where('assignee_id', $user->id))
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

                $query->where(function ($query) use ($like) {
                    $query->whereLike('title', $like)
                        ->orWhereHas('project', fn ($query) => $query->whereLike('name', $like))
                        ->orWhereHas('assignee', fn ($query) => $query->whereLike('name', $like));
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('projects.kanban-all', [
            'projects' => $projects,
            'lanes' => $this->lanes($tasks),
            'taskCount' => $tasks->count(),
            'doneCount' => $tasks->where('status', Task::STATUS_DONE)->count(),
            'filters' => $filters,
        ]);
    }

    /**
     * @return array<string, array{label: string, hint: string, tasks: Collection<int, Task>}>
     */
    private function lanes(Collection $tasks): array
    {
        return [
            'belum' => [
                'label' => 'Belum Dikerjakan',
                'hint' => 'Antrean pekerjaan',
                'tasks' => $tasks->where('status', Task::STATUS_BELUM),
            ],
            'berjalan' => [
                'label' => 'Sedang Dikerjakan',
                'hint' => 'Sedang berjalan',
                'tasks' => $tasks->whereIn('status', [Task::STATUS_BERJALAN, Task::STATUS_TERHAMBAT]),
            ],
            'ditinjau' => [
                'label' => 'Ditinjau',
                'hint' => 'Menunggu review',
                'tasks' => $tasks->where('status', Task::STATUS_DITINJAU),
            ],
            'done' => [
                'label' => 'Selesai',
                'hint' => 'Sudah tuntas',
                'tasks' => $tasks->where('status', Task::STATUS_DONE),
            ],
        ];
    }
}
