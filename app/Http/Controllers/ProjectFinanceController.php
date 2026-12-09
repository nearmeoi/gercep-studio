<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProjectFinanceRequest;
use App\Models\Project;
use App\Models\ProjectFinance;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProjectFinanceController extends Controller
{
    public function show(Project $project): View
    {
        $this->authorize('viewFinance', $project);

        $project->load(['client', 'finance.updater']);

        $finance = $project->finance ?? new ProjectFinance([
            'contract_value' => 0,
            'amount_received' => 0,
            'cost_value' => 0,
        ]);

        return view('projects.finance', compact('project', 'finance'));
    }

    public function update(UpdateProjectFinanceRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('updateFinance', $project);

        $data = $request->validated();
        $data['updated_by'] = $request->user()->id;

        $project->finance()->updateOrCreate([], $data);

        return back()->with('success', 'Data keuangan proyek berhasil disimpan.');
    }
}
