<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMilestoneRequest;
use App\Models\Milestone;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MilestoneController extends Controller
{
    public function store(StoreMilestoneRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $project->milestones()->create($request->stageData() + [
            'sort_order' => ($project->milestones()->max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', 'Tahap berhasil ditambahkan.');
    }

    public function update(StoreMilestoneRequest $request, Milestone $milestone): RedirectResponse
    {
        $this->authorizeStage($milestone);

        if ($milestone->invoice()->exists()) {
            return back()->with('error', 'Tahap ini sudah ditagih, jadi isinya dikunci.');
        }

        $milestone->update($request->stageData());

        return back()->with('success', 'Tahap berhasil diperbarui.');
    }

    public function toggle(Milestone $milestone): RedirectResponse
    {
        $this->authorize('update', $milestone->project);

        if ($milestone->is_completed && $milestone->invoice()->exists()) {
            return back()->with('error', 'Tahap ini sudah ditagih. Batalkan tagihannya dulu sebelum membukanya kembali.');
        }

        $milestone->update(['is_completed' => ! $milestone->is_completed]);

        return back()->with('success', $milestone->is_completed
            ? 'Tahap selesai. Berikutnya: minta persetujuan klien.'
            : 'Tahap dibuka kembali.');
    }

    /** Klien menyetujui di luar halaman publik, misalnya lewat WhatsApp. */
    public function approve(Request $request, Milestone $milestone): RedirectResponse
    {
        $this->authorize('update', $milestone->project);
        abort_unless($milestone->is_completed && $milestone->approved_at === null, 404);

        $milestone->approve('Dicatat oleh '.$request->user()->name);

        return back()->with('success', 'Persetujuan klien dicatat.');
    }

    public function destroy(Milestone $milestone): RedirectResponse
    {
        $this->authorize('update', $milestone->project);

        if ($milestone->invoice()->exists()) {
            return back()->with('error', 'Tahap ini sudah ditagih sehingga tidak dapat dihapus.');
        }

        $milestone->delete();

        return back()->with('success', 'Tahap berhasil dihapus.');
    }

    /** Tim keuangan boleh mengisi nilai termin walau bukan anggota proyek. */
    private function authorizeStage(Milestone $milestone): void
    {
        abort_unless(
            auth()->user()->isFinanceTeam() || auth()->user()->can('update', $milestone->project),
            403,
        );
    }
}
