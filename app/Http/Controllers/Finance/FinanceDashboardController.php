<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\FinanceAccount;
use App\Models\FinanceEntry;
use App\Models\Invoice;
use App\Models\Project;
use App\Services\FinanceService;
use Illuminate\View\View;

class FinanceDashboardController extends Controller
{
    public function __invoke(FinanceService $finance): View
    {
        $projects = Project::query()
            ->with('client:id,name,company,source,commission_rate,project_value')
            ->withFinanceTotals()
            ->get();

        $globalEntries = FinanceEntry::query()
            ->whereNull('project_id')
            ->get();

        $summary = $finance->overview($projects, $globalEntries);

        $topProjects = $projects
            ->map(fn (Project $project): array => [
                'project' => $project,
                'summary' => $finance->forAggregatedProject($project),
            ])
            ->sortByDesc(fn (array $row): int => $row['summary']['profit'])
            ->take(5)
            ->values();

        $recent = FinanceEntry::query()
            ->with(['project:id,name', 'category:id,name', 'user:id,name'])
            ->latest('entry_date')
            ->latest('id')
            ->limit(8)
            ->get();

        $monthly = $finance->monthlySeries(6);

        $categoryBreakdown = FinanceEntry::query()
            ->where('type', FinanceEntry::TYPE_KELUAR)
            ->selectRaw('finance_category_id, SUM(nominal) as total')
            ->with('category:id,name')
            ->groupBy('finance_category_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return view('finance.index', compact(
            'projects',
            'globalEntries',
            'summary',
            'topProjects',
            'recent',
            'monthly',
            'categoryBreakdown',
        ) + [
            'accounts' => FinanceAccount::active()->withBalance()->orderBy('name')->get(),
            'dueBills' => Bill::unpaid()->orderBy('due_date')->limit(5)->get(),
            'unpaidInvoices' => Invoice::unpaid()->with('client:id,name,company')->orderBy('due_date')->limit(5)->get(),
        ]);
    }
}
