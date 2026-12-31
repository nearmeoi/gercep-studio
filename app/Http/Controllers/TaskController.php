<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function create(Request $request, Project $project): View
    {
        $this->authorize('create', [Task::class, $project]);

        $phase = in_array($request->query('phase'), array_keys(Project::PHASES), true)
            ? $request->query('phase')
            : array_key_first(Project::PHASES);

        $users = User::query()->active()->orderBy('name')->get(['id', 'name']);

        return view('tasks.create', [
            'project' => $project,
            'task' => new Task([
                'phase' => $phase,
                'status' => Task::STATUS_BELUM,
                'due_date' => null,
            ]),
            'users' => $users,
        ]);
    }

    public function store(StoreTaskRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('create', [Task::class, $project]);

        $data = $request->validated();
        $data['project_id'] = $project->id;
        $data['created_by'] = $request->user()->id;
        $data['sort_order'] = $data['sort_order'] ?? (($project->tasks()->max('sort_order') ?? 0) + 1);

        $task = Task::create($data);

        return redirect()
            ->to(route('projects.show', $project).'#fase-'.$task->phase)
            ->with('success', 'Tugas berhasil ditambahkan.');
    }

    public function edit(Task $task): View
    {
        $this->authorize('update', $task);

        $task->load('project');
        $users = User::query()->active()->orderBy('name')->get(['id', 'name']);

        return view('tasks.edit', compact('task', 'users'));
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $task->update($request->validated());

        return redirect()
            ->to(route('projects.show', $task->project_id).'#fase-'.$task->phase)
            ->with('success', 'Tugas berhasil diperbarui.');
    }

    public function updateStatus(UpdateTaskStatusRequest $request, Task $task): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $task);

        $task->update(['status' => $request->validated('status')]);

        if ($request->wantsJson()) {
            $project = $task->project->refresh();

            return response()->json([
                'task' => [
                    'id' => $task->id,
                    'status' => $task->status,
                    'status_label' => $task->status_label,
                ],
                'project' => [
                    'progress_percent' => $project->progress_percent,
                    'task_count' => $project->tasks()->count(),
                    'done_count' => $project->tasks()->where('status', Task::STATUS_DONE)->count(),
                ],
            ]);
        }

        return back()->with('success', 'Status tugas "'.$task->title.'" diperbarui menjadi '.$task->status_label.'.');
    }

    /**
     * Simpan urutan hasil tarik-lepas. Hanya tugas yang dikirim yang bertukar
     * tempat; tugas lain di proyek ini tidak bergeser.
     */
    public function reorder(Request $request, Project $project): JsonResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer', 'distinct'],
            'phase' => ['nullable', Rule::in(array_keys(Project::PHASES))],
        ]);
        $ids = array_map(intval(...), $data['ids']);

        DB::transaction(function () use ($project, $ids, $data): void {
            $tasks = $project->tasks()->lockForUpdate()->get(['id', 'phase', 'sort_order']);
            abort_if(array_diff($ids, $tasks->modelKeys()) !== [], 422, 'Daftar tugas sudah berubah. Muat ulang halaman.');

            $queue = $ids;

            foreach ($tasks as $index => $task) {
                $id = in_array($task->id, $ids, true) ? array_shift($queue) : $task->id;
                $changes = ['sort_order' => $index + 1];

                if (isset($data['phase']) && in_array($id, $ids, true)) {
                    $changes['phase'] = $data['phase'];
                }

                Task::query()->whereKey($id)->toBase()->update($changes);
            }
        });

        return response()->json(['saved' => true]);
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $project = $task->project;
        $task->delete();

        return redirect()
            ->to(route('projects.show', $project).'#fase-'.$task->phase)
            ->with('success', 'Tugas berhasil dihapus.');
    }
}
