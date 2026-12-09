<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceEntry;
use App\Models\Project;
use App\Services\FinanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceProjectController extends Controller
{
    public function index(Request $request, FinanceService $finance): View
    {
        $q = trim((string) $request->query('q'));
        $status = array_key_exists((string) $request->query('status'), Project::STATUSES)
            ? (string) $request->query('status')
            : '';

        $projects = Project::query()
            ->with('client:id,name,company,source,commission_rate,project_value')
            ->withFinanceTotals()
            ->when($q !== '', function (Builder $query) use ($q): void {
                $term = '%'.$q.'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->whereLike('name', $term)
                        ->orWhereHas('client', fn (Builder $client) => $client->whereLike('name', $term)->orWhereLike('company', $term));
                });
            })
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $allProjects = Project::query()
            ->with('client:id,name,company,source,commission_rate,project_value')
            ->withFinanceTotals()
            ->get();

        $globalEntries = FinanceEntry::query()->whereNull('project_id')->get();
        $summary = $finance->overview($allProjects, $globalEntries);

        return view('finance.projects', compact('projects', 'summary', 'q', 'status'));
    }
}
