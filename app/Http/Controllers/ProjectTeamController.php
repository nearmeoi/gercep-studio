<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectTeamController extends Controller
{
    public function edit(Request $request, Project $project): View
    {
        $this->authorize('view', $project);

        $project->load(['manager', 'members']);

        $availableUsers = User::query()
            ->active()
            ->whereNotIn('id', $project->members->pluck('id'))
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('projects.team', compact('project', 'availableUsers'));
    }

    public function store(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'project_role' => ['nullable', 'string', 'max:60'],
        ]);

        $project->members()->syncWithoutDetaching([
            $data['user_id'] => ['project_role' => $data['project_role'] ?: null],
        ]);

        return back()->with('success', 'Anggota tim berhasil ditambahkan.');
    }

    public function destroy(Project $project, User $user): RedirectResponse
    {
        $this->authorize('update', $project);

        $project->members()->detach($user->id);

        return back()->with('success', 'Anggota tim berhasil dikeluarkan.');
    }

    public function updateManager(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
        ]);

        $project->update(['manager_id' => $data['manager_id'] ?? null]);

        return back()->with('success', 'Project Manager berhasil diperbarui.');
    }
}
