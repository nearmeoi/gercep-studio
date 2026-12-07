<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Revision;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PublicRevisionController extends Controller
{
    public function store(Request $request, string $token): RedirectResponse
    {
        $project = Project::query()
            ->where('public_token', $token)
            ->where('public_enabled', true)
            ->firstOrFail();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:2000'],
            'related' => ['nullable', 'string', 'regex:/^(phase:(analisis|desain|development|pengujian|deployment)|task:\d+)$/'],
        ], [
            'title.required' => 'Judul revisi wajib diisi.',
            'title.max' => 'Judul revisi maksimal 160 karakter.',
            'description.required' => 'Deskripsi revisi wajib diisi.',
            'description.max' => 'Deskripsi revisi maksimal 2.000 karakter.',
            'related.regex' => 'Pilihan task atau fase tidak valid.',
        ]);

        $related = $data['related'] ?? null;
        $phase = null;
        $taskId = null;

        if ($related !== null && str_starts_with($related, 'phase:')) {
            $phase = substr($related, 6);
        } elseif ($related !== null && str_starts_with($related, 'task:')) {
            $taskId = (int) substr($related, 5);
            $task = $project->tasks()->find($taskId);

            if (! $task) {
                throw ValidationException::withMessages([
                    'related' => 'Tugas yang dipilih bukan bagian dari proyek ini.',
                ]);
            }

            $phase = $task->phase;
        }

        $revision = $project->revisions()->create([
            'title' => $data['title'],
            'description' => $data['description'],
            'phase' => $phase,
            'task_id' => $taskId,
            'status' => Revision::STATUS_DIAJUKAN,
            'submitted_at' => now(),
        ]);

        return redirect()
            ->to(route('public.projects.show', $token).'#revisi')
            ->with('revision_success', 'Revisi #'.$revision->number.' berhasil dikirim. Tim Gercep akan meninjaunya.');
    }
}
