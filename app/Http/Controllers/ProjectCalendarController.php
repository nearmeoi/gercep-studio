<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\CalendarService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

class ProjectCalendarController extends Controller
{
    public function show(Request $request, Project $project, CalendarService $calendar): View
    {
        $this->authorize('view', $project);

        $month = $this->resolveMonth($request);
        $events = $calendar->forMonth($month, $project);

        return view('projects.calendar', [
            'project' => $project->load('client'),
            'month' => $month,
            'events' => $events,
        ]);
    }

    private function resolveMonth(Request $request): Carbon
    {
        try {
            if (preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))) {
                return Carbon::createFromFormat('Y-m', (string) $request->query('month'))->startOfMonth();
            }
        } catch (Throwable) {
            // Fall through to the current month for invalid input.
        }

        return today()->startOfMonth();
    }
}
