<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicMilestoneController extends Controller
{
    /** Klien menyetujui tahap yang sudah selesai lewat tautan publik. */
    public function approve(Request $request, string $token, int $milestone): RedirectResponse
    {
        $project = Project::query()
            ->where('public_token', $token)
            ->where('public_enabled', true)
            ->firstOrFail();

        $stage = $project->milestones()->where('is_completed', true)->findOrFail($milestone);

        $data = $request->validateWithBag('approval', [
            'approver' => ['required', 'string', 'max:120'],
        ], [
            'approver.required' => 'Isi nama Anda sebagai tanda persetujuan.',
        ]);

        if ($stage->approved_at === null) {
            $stage->approve(trim($data['approver']));
        }

        return redirect()
            ->to(route('public.projects.show', $token).'#tahap')
            ->with('approval_success', 'Terima kasih! Tahap "'.$stage->title.'" sudah disetujui.');
    }
}
