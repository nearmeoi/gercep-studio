<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use App\Services\WeeklyReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        $q = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), array_keys(Project::STATUSES), true)
            ? $request->query('status')
            : null;

        $projects = Project::query()
            ->with('client')
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => fn ($query) => $query->where('status', Task::STATUS_DONE),
            ])
            ->search($q)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByRaw("CASE status WHEN 'berjalan' THEN 1 WHEN 'tertunda' THEN 2 ELSE 3 END")
            ->latest('updated_at')
            ->paginate(9)
            ->withQueryString();

        return view('projects.index', compact('projects', 'q', 'status'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Project::class);

        $clients = Client::query()->orderBy('name')->get(['id', 'name', 'company', 'status']);
        $selectedClientId = $request->integer('client_id') ?: null;

        return view('projects.create', [
            'project' => new Project([
                'client_id' => $selectedClientId,
                'status' => Project::STATUS_BERJALAN,
                'start_date' => today(),
            ]),
            'clients' => $clients,
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $project = Project::create($request->validated() + [
            'created_by' => $request->user()->id,
            'progress_percent' => 0,
        ]);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Proyek berhasil dibuat. Tambahkan tugas, lalu aktifkan tautan publik jika perlu dibagikan.');
    }

    public function show(Project $project): View
    {
        $this->authorize('view', $project);

        $project->load([
            'client',
            'creator',
            'tasks.assignee',
            'milestones',
            'revisions.task',
            'revisions.responder',
        ]);

        $phaseStats = $project->phaseStats();
        $totalTasks = $project->tasks->count();
        $doneTasks = $project->tasks->where('status', Task::STATUS_DONE)->count();
        $doneThisWeek = $project->tasks
            ->where('status', Task::STATUS_DONE)
            ->filter(fn (Task $task) => $task->completed_at !== null
                && $task->completed_at->betweenIncluded(today()->startOfWeek(), today()->endOfWeek()))
            ->count();
        $members = $project->tasks->pluck('assignee')->filter()->unique('id')->values();

        return view('projects.show', compact(
            'project',
            'phaseStats',
            'totalTasks',
            'doneTasks',
            'doneThisWeek',
            'members',
        ));
    }

    public function weekly(Request $request, Project $project, WeeklyReportService $weeklyReport): View
    {
        $this->authorize('view', $project);

        $weekStart = $this->resolveWeek($request);
        $report = $weeklyReport->forWeek($project, $weekStart);

        return view('projects.weekly', [
            'project' => $project->load('client'),
            'report' => $report,
        ]);
    }

    public function report(Request $request, Project $project, WeeklyReportService $weeklyReport): View
    {
        $this->authorize('view', $project);

        $weekStart = $this->resolveWeek($request);
        $report = $weeklyReport->forWeek($project, $weekStart);

        return view('projects.report', [
            'project' => $project->load('client'),
            'report' => $report,
        ]);
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);

        $clients = Client::query()->orderBy('name')->get(['id', 'name', 'company', 'status']);

        return view('projects.edit', compact('project', 'clients'));
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $project->update($request->validated());

        return redirect()->route('projects.show', $project)
            ->with('success', 'Proyek berhasil diperbarui.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $project->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Proyek berhasil dihapus.');
    }

    public function togglePublic(Project $project): RedirectResponse
    {
        $this->authorize('managePublicLink', $project);

        if (! $project->public_token) {
            $project->public_token = Project::newPublicToken();
        }

        $project->public_enabled = ! $project->public_enabled;
        $project->save();

        return back()->with(
            'success',
            $project->public_enabled
                ? 'Tautan publik diaktifkan. Siapa pun yang memiliki tautan dapat melihat ringkasan proyek.'
                : 'Tautan publik dinonaktifkan. Akses ke tautan lama langsung ditolak.'
        );
    }

    public function regeneratePublic(Project $project): RedirectResponse
    {
        $this->authorize('managePublicLink', $project);

        $project->forceFill(['public_token' => Project::newPublicToken()])->save();

        return back()->with('success', 'Tautan publik baru dibuat. Tautan lama tidak berlaku lagi.');
    }

    private function resolveWeek(Request $request): Carbon
    {
        try {
            $date = $request->filled('week')
                ? Carbon::parse((string) $request->query('week'))
                : today();
        } catch (Throwable) {
            $date = today();
        }

        return $date->startOfWeek(Carbon::MONDAY);
    }
}
