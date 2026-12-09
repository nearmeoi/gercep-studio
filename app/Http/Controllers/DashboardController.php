<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();

        $counts = [
            'baru' => Client::where('status', Client::STATUS_BARU)->count(),
            'negosiasi' => Client::where('status', Client::STATUS_NEGOSIASI)->count(),
            'deal' => Client::where('status', Client::STATUS_DEAL)->count(),
            'overdue' => Client::overdueFollowUp()->count(),
        ];

        $overdueClients = Client::overdueFollowUp()
            ->with('latestFollowUp')
            ->orderBy('next_follow_up_date')
            ->limit(6)
            ->get();

        $activeProjects = Project::query()
            ->visibleTo($user)
            ->with('client')
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => fn ($query) => $query->where('status', Task::STATUS_DONE),
            ])
            ->where('status', Project::STATUS_BERJALAN)
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->limit(4)
            ->get();

        $recentClients = Client::query()
            ->with('latestFollowUp')
            ->latest('updated_at')
            ->limit(5)
            ->get();

        $todayFollowUps = Client::query()
            ->open()
            ->whereDate('next_follow_up_date', today())
            ->orderBy('next_follow_up_date')
            ->limit(5)
            ->get();

        $weeklyDone = Task::query()
            ->visibleTo($user)
            ->doneBetween(today()->startOfWeek(), today()->endOfWeek())
            ->count();

        $blockedTasks = Task::query()
            ->visibleTo($user)
            ->where('status', Task::STATUS_TERHAMBAT)
            ->count();

        $openTasks = Task::query()->visibleTo($user)->pending()->count();

        return view('dashboard', compact(
            'counts',
            'overdueClients',
            'activeProjects',
            'recentClients',
            'todayFollowUps',
            'weeklyDone',
            'blockedTasks',
            'openTasks',
        ));
    }
}
