<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreArchiveDocumentRequest;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Support\PrivateStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $projects = Project::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->filter(fn (Project $project): bool => Gate::forUser($user)->allows('view', $project))
            ->values();

        $projectIds = $projects->pluck('id');

        $filters = $request->validate([
            'project_id' => ['nullable', 'integer'],
            'category' => ['nullable', 'string'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $documents = ProjectDocument::query()
            ->with(['project:id,name', 'uploader:id,name'])
            ->whereIn('project_id', $projectIds)
            ->when($filters['project_id'] ?? null, fn ($query, $projectId) => $query->where('project_id', $projectId))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

                $query->where(function ($query) use ($like) {
                    $query->whereLike('title', $like)
                        ->orWhereLike('original_name', $like);
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('archive.index', [
            'projects' => $projects,
            'documents' => $documents,
            'categories' => ProjectDocument::CATEGORIES,
            'filters' => $filters,
            'uploadOpen' => $request->boolean('upload'),
        ]);
    }

    public function store(StoreArchiveDocumentRequest $request): RedirectResponse
    {
        $project = Project::query()->findOrFail($request->validated('project_id'));

        $this->authorize('update', $project);

        $file = $request->file('file');
        $directory = 'project-documents/'.$project->id;
        $storedName = uniqid('doc-', true).'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs($directory, $storedName, PrivateStorage::diskName());

        $project->documents()->create([
            'category' => $request->validated('category'),
            'title' => $request->validated('title'),
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('archive.index', ['project_id' => $project->id])
            ->with('success', 'Dokumen berhasil diunggah ke arsip.');
    }
}
