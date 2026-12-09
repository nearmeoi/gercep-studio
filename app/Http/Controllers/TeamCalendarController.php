<?php

namespace App\Http\Controllers;

use App\Services\CalendarService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

class TeamCalendarController extends Controller
{
    public function index(Request $request, CalendarService $calendar): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $month = $this->resolveMonth($request);
        $events = $calendar->forMonth($month, null, $request->user());

        return view('calendar.team', [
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
