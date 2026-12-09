<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectDocumentRequest;
use App\Models\Project;
use App\Models\ProjectDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectDocumentController extends Controller
{
    public function index(Project $project): View
    {
        $this->authorize('view', $project);

        $documents = $project->documents()->with('uploader:id,name')->get();

        return view('projects.archive', compact('project', 'documents'));
    }

    public function store(StoreProjectDocumentRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $file = $request->file('file');
        $directory = 'project-documents/'.$project->id;
        $storedName = uniqid('doc-', true).'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs($directory, $storedName, 'local');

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
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    public function destroy(Request $request, Project $project, ProjectDocument $document): RedirectResponse
    {
        $this->authorize('update', $project);

        abort_unless($document->project_id === $project->id, 404);
        abort_unless($request->user()->isAdmin() || $document->uploaded_by === $request->user()->id, 403);

        Storage::disk('local')->delete($document->path);
        $document->delete();

        return back()->with('success', 'Dokumen berhasil dihapus dari arsip.');
    }
}
