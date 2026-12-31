<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectDocumentRequest;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Services\ProjectPaperService;
use App\Support\PrivateStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectDocumentController extends Controller
{
    public function index(Request $request, Project $project, ProjectPaperService $papers): View
    {
        $this->authorize('viewDocuments', $project);

        return view('projects.archive', ['project' => $project, 'papers' => $papers->for($project, $request->user())]);
    }

    public function store(StoreProjectDocumentRequest $request, Project $project): RedirectResponse
    {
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

        return back()->with('success', 'Dokumen berhasil diunggah ke arsip proyek.');
    }

    public function download(Request $request, Project $project, ProjectDocument $document): StreamedResponse
    {
        $this->authorize('view', $project);

        abort_unless($document->project_id === $project->id, 404);
        abort_unless(PrivateStorage::disk()->exists($document->path), 404);

        return PrivateStorage::disk()->download($document->path, $document->original_name);
    }

    public function destroy(Request $request, Project $project, ProjectDocument $document): RedirectResponse
    {
        $this->authorize('update', $project);

        abort_unless($document->project_id === $project->id, 404);
        abort_unless($request->user()->isAdmin() || $document->uploaded_by === $request->user()->id, 403);

        PrivateStorage::disk()->delete($document->path);
        $document->delete();

        return back()->with('success', 'Dokumen berhasil dihapus dari arsip.');
    }
}
