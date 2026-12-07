<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMilestoneRequest;
use App\Models\Milestone;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class MilestoneController extends Controller
{
    public function store(StoreMilestoneRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $project->milestones()->create([
            'title' => $request->validated('title'),
            'due_date' => $request->validated('due_date'),
            'sort_order' => ($project->milestones()->max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', 'Milestone berhasil ditambahkan.');
    }

    public function toggle(Milestone $milestone): RedirectResponse
    {
        $this->authorize('update', $milestone->project);

        $milestone->update(['is_completed' => ! $milestone->is_completed]);

        return back()->with('success', 'Status milestone diperbarui.');
    }

    public function destroy(Milestone $milestone): RedirectResponse
    {
        $this->authorize('update', $milestone->project);

        $milestone->delete();

        return back()->with('success', 'Milestone berhasil dihapus.');
    }
}
