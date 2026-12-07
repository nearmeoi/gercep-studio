<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRevisionRequest;
use App\Models\Revision;
use Illuminate\Http\RedirectResponse;

class RevisionController extends Controller
{
    public function update(UpdateRevisionRequest $request, Revision $revision): RedirectResponse
    {
        $this->authorize('update', $revision->project);

        $data = $request->validated();

        $revision->update([
            'status' => $data['status'],
            'response_note' => $data['response_note'] ?? null,
            'responded_by' => $request->user()->id,
            'responded_at' => now(),
        ]);

        return back()->with('success', 'Revisi berhasil diperbarui.');
    }
}
