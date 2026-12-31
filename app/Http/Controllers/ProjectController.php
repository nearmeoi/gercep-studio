<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConvertClientToProjectRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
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
        $archived = $request->boolean('arsip');

        $projects = Project::query()
            ->visibleTo($request->user())
            ->with('client')
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => fn ($query) => $query->where('status', Task::STATUS_DONE),
            ])
            ->search($q)
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->notArchived())
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByRaw("CASE status WHEN 'berjalan' THEN 1 WHEN 'tertunda' THEN 2 ELSE 3 END")
            ->latest('updated_at')
            ->paginate(9)
            ->withQueryString();

        return view('projects.index', compact('projects', 'q', 'status', 'archived'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Project::class);

        $clients = Client::query()->orderBy('name')->get(['id', 'name', 'company', 'status']);
        $managers = User::query()->active()->orderBy('name')->get(['id', 'name']);
        $selectedClientId = $request->integer('client_id') ?: null;

        return view('projects.create', [
            'project' => new Project([
                'client_id' => $selectedClientId,
                'manager_id' => $request->user()->id,
                'status' => Project::STATUS_BERJALAN,
                'start_date' => today(),
            ]),
            'clients' => $clients,
            'managers' => $managers,
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $data = $request->validated();
        $data['manager_id'] ??= $request->user()->id;

        $project = Project::create($data + [
            'created_by' => $request->user()->id,
            'progress_percent' => 0,
        ]);

        $this->attachCreatorAsMember($project, $request->user());

        return redirect()->route('projects.show', $project)
            ->with('success', 'Proyek berhasil dibuat. Tambahkan tugas, lalu aktifkan tautan publik jika perlu dibagikan.');
    }

    public function createFromClient(Request $request, Client $client): View|RedirectResponse
    {
        $this->authorize('view', $client);
        $this->authorize('create', Project::class);

        if ($client->status !== Client::STATUS_DEAL) {
            return redirect()->route('clients.show', $client)
                ->with('error', 'Jadikan Proyek hanya tersedia untuk klien berstatus Deal.');
        }

        if ($existing = $client->convertedProject()->visibleTo($request->user())->first()) {
            return redirect()->route('projects.show', $existing)
                ->with('error', 'Klien ini sudah dikonversi menjadi proyek.');
        }

        if ($client->convertedProject()->exists()) {
            return redirect()->route('clients.show', $client)
                ->with('error', 'Klien ini sudah dikonversi menjadi proyek oleh anggota tim lain.');
        }

        return view('projects.convert', [
            'project' => new Project([
                'client_id' => $client->id,
                'manager_id' => auth()->id(),
                'name' => $client->prospective_project_name ?: $client->name,
                'description' => $client->prospective_project_description,
                'status' => Project::STATUS_BERJALAN,
                'start_date' => today(),
            ]),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name', 'company', 'status']),
            'managers' => User::query()->active()->orderBy('name')->get(['id', 'name']),
            'conversionClient' => $client,
        ]);
    }

    public function storeFromClient(ConvertClientToProjectRequest $request, Client $client): RedirectResponse
    {
        $this->authorize('view', $client);
        $this->authorize('create', Project::class);

        if ($client->status !== Client::STATUS_DEAL) {
            return redirect()->route('clients.show', $client)
                ->with('error', 'Jadikan Proyek hanya tersedia untuk klien berstatus Deal.');
        }

        if ($existing = $client->convertedProject()->visibleTo($request->user())->first()) {
            return redirect()->route('projects.show', $existing)
                ->with('error', 'Klien ini sudah memiliki proyek hasil konversi.');
        }

        if ($client->convertedProject()->exists()) {
            return redirect()->route('clients.show', $client)
                ->with('error', 'Klien ini sudah dikonversi menjadi proyek oleh anggota tim lain.');
        }

        $data = $request->validated();
        $data['client_id'] = $client->id;
        $data['is_conversion'] = true;
        $data['manager_id'] ??= $request->user()->id;

        $project = Project::create($data + [
            'created_by' => $request->user()->id,
            'progress_percent' => 0,
        ]);

        $this->attachCreatorAsMember($project, $request->user());

        return redirect()->route('projects.show', $project)
            ->with('success', 'Proyek berhasil dibuat dari klien Deal. Data calon proyek tetap dapat diperbarui lewat halaman klien.');
    }

    public function show(Project $project): View
    {
        $this->authorize('view', $project);

        $project->load([
            'client',
            'creator',
            'manager',
            'members',
            'finance',
            'tasks.assignee',
            'milestones.invoice',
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
        $members = $project->members
            ->merge($project->tasks->pluck('assignee')->filter())
            ->when($project->manager, fn ($collection, $manager) => $collection->push($manager))
            ->unique('id')
            ->values();

        return view('projects.show', compact(
            'project',
            'phaseStats',
            'totalTasks',
            'doneTasks',
            'doneThisWeek',
            'members',
        ));
    }

    public function weekly(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('view', $project);

        // "Minggu ini" sudah digabung ke Laporan; tautan lama tetap berfungsi.
        return redirect()->route('projects.report', array_filter([
            'project' => $project,
            'week' => $request->query('week'),
        ]));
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
        $managers = User::query()->active()->orderBy('name')->get(['id', 'name']);

        return view('projects.edit', compact('project', 'clients', 'managers'));
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $project->update($request->validated());

        $finished = $project->wasChanged('status') && $project->status === Project::STATUS_SELESAI;

        return redirect()->route('projects.show', $project)
            ->with('success', $finished ? 'Proyek selesai. Kerja bagus, tim!' : 'Proyek berhasil diperbarui.')
            ->with('celebrate', $finished);
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        if ($project->financeEntries()->exists() || $project->invoices()->exists() || $project->bills()->exists()) {
            return back()->with('error', 'Proyek ini memiliki transaksi atau tagihan sehingga tidak dapat dihapus. Arsipkan proyek agar riwayat keuangannya tetap utuh.');
        }

        $project->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Proyek berhasil dihapus.');
    }

    public function toggleArchive(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $project->forceFill(['archived_at' => $project->isArchived() ? null : now()])->save();

        return back()->with('success', $project->isArchived()
            ? 'Proyek diarsipkan. Data dan keuangannya tetap tersimpan.'
            : 'Proyek dikembalikan ke daftar aktif.');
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

    private function attachCreatorAsMember(Project $project, User $user): void
    {
        // Admin sudah melihat semua proyek; role lain perlu menjadi anggota.
        if ($user->isAdmin()) {
            return;
        }

        $project->members()->syncWithoutDetaching([
            $user->id => ['project_role' => 'Project Manager'],
        ]);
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
