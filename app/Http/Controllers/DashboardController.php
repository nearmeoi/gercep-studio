<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use App\Services\AttentionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AttentionService $attention): View
    {
        $user = $request->user();

        $visibleTasks = fn () => Task::query()
            ->visibleTo($user)
            ->whereHas('project', fn ($project) => $project->notArchived());
        $myTasks = fn () => $visibleTasks()->pending()->where('assignee_id', $user->id);

        $statusCounts = Client::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboard', [
            'greeting' => $this->greeting(),
            'attendance' => Attendance::currentFor($user),
            'attention' => $attention->for($user),
            'todayFollowUps' => Client::query()
                ->open()
                ->whereDate('next_follow_up_date', today())
                ->orderBy('name')
                ->limit(5)
                ->get(),
            'myTasks' => $myTasks()
                ->with('project:id,name')
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date')
                ->orderBy('id')
                ->limit(6)
                ->get(),
            'myTaskCount' => $myTasks()->count(),
            // Termasuk yang sudah lewat tenggat, karena masih harus dibereskan.
            'myWeekCount' => $myTasks()->whereDate('due_date', '<=', today()->endOfWeek())->count(),
            'counts' => [
                'baru' => (int) ($statusCounts[Client::STATUS_BARU] ?? 0),
                'dihubungi' => (int) ($statusCounts[Client::STATUS_DIHUBUNGI] ?? 0),
                'negosiasi' => (int) ($statusCounts[Client::STATUS_NEGOSIASI] ?? 0),
                'deal' => (int) ($statusCounts[Client::STATUS_DEAL] ?? 0),
            ],
            'activeProjects' => Project::query()
                ->visibleTo($user)
                ->notArchived()
                ->with('client')
                ->withCount([
                    'tasks',
                    'tasks as done_tasks_count' => fn ($query) => $query->where('status', Task::STATUS_DONE),
                ])
                ->where('status', Project::STATUS_BERJALAN)
                ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
                ->orderBy('deadline')
                ->limit(4)
                ->get(),
            'weeklyDone' => $visibleTasks()->doneBetween(today()->startOfWeek(), today()->endOfWeek())->count(),
            'openTasks' => $visibleTasks()->pending()->count(),
            'blockedTasks' => $visibleTasks()->where('status', Task::STATUS_TERHAMBAT)->count(),
        ]);
    }

    private function greeting(): string
    {
        return match (true) {
            now()->hour < 11 => 'Selamat pagi',
            now()->hour < 15 => 'Selamat siang',
            now()->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
