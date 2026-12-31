<?php

namespace App\Http\Controllers;

use App\Services\AttentionService;
use App\Services\ExecutiveSummaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExecutiveDashboardController extends Controller
{
    public function __invoke(Request $request, ExecutiveSummaryService $summary, AttentionService $attention): View
    {
        $user = $request->user();

        return view('executive', [
            // Nominal tetap hanya untuk yang punya akses Keuangan.
            'money' => $user->isFinanceTeam() ? $summary->money() : null,
            'projects' => $summary->projects(),
            'pipeline' => $summary->pipeline(),
            'team' => $summary->team(),
            'attention' => $attention->for($user),
        ]);
    }
}
