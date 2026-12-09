<?php

namespace App\View\Composers;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NavigationComposer
{
    public function compose(View $view): void
    {
        if (! Auth::check()) {
            return;
        }

        $clientCounts = array_fill_keys(array_keys(Client::STATUSES), 0);
        Client::query()->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->get()
            ->each(function ($row) use (&$clientCounts) {
                $clientCounts[$row->status] = (int) $row->aggregate;
            });

        $projectCounts = array_fill_keys(array_keys(Project::STATUSES), 0);
        Project::query()
            ->visibleTo(Auth::user())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->get()
            ->each(function ($row) use (&$projectCounts) {
                $projectCounts[$row->status] = (int) $row->aggregate;
            });

        $view->with([
            'navClientCounts' => $clientCounts,
            'navProjectCounts' => $projectCounts,
            'navOverdueCount' => Client::overdueFollowUp()->count(),
            'navActiveProjects' => $projectCounts[Project::STATUS_BERJALAN] ?? 0,
        ]);
    }
}
