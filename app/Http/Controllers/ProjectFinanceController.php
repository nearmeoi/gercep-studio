<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Finance\FinanceTransactionController;
use App\Http\Requests\SaveFinanceEntryRequest;
use App\Http\Requests\UpdateProjectFinanceRequest;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\Project;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectFinanceController extends Controller
{
    public function show(Request $request, Project $project, FinanceService $finance): View
    {
        $this->authorize('viewFinance', $project);

        $project->load([
            'client',
            'manager',
            'members',
            'financeEntries.category',
            'financeEntries.user',
            'financeEntries.account',
            'milestones.invoice',
            'invoices',
            'quote',
        ]);

        $canManage = $request->user()->can('updateFinance', $project);
        $isFinanceTeam = $request->user()->isFinanceTeam();
        $summary = $finance->forProject($project, $project->financeEntries);

        $users = $project->members
            ->when($project->manager, fn ($members) => $members->push($project->manager))
            ->unique('id')
            ->sortBy('name')
            ->values();

        $categories = FinanceCategory::query()->ordered()->get(['id', 'name', 'kind']);

        // Tombol "Bayar" di RAB mengisi formulir transaksi; tidak ada yang tersimpan sebelum dikonfirmasi.
        $budget = $isFinanceTeam && $project->quote?->isBudgeted() ? $finance->budgetProgress($project) : null;
        $payee = $canManage && $budget ? $budget['team']->firstWhere('user_id', $request->integer('bayar')) : null;

        return view('projects.finance', compact(
            'budget',
            'payee',
            'project',
            'summary',
            'canManage',
            'isFinanceTeam',
            'users',
            'categories',
        ));
    }

    public function update(UpdateProjectFinanceRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('updateFinance', $project);

        $project->update($request->validated());

        return back()->with('success', 'Pengaturan keuangan proyek berhasil disimpan.');
    }

    public function storeEntry(SaveFinanceEntryRequest $request, Project $project, FinanceService $finance): RedirectResponse
    {
        $this->authorize('updateFinance', $project);

        $finance->createEntry($request->validated(), $request->user(), $project);

        // Bukan back(): alamat "?bayar=" akan membuka lagi formulir yang baru selesai diisi.
        return redirect()->route('projects.finance', $project)->with('success', 'Transaksi keuangan proyek berhasil ditambahkan.');
    }

    public function updateEntry(SaveFinanceEntryRequest $request, Project $project, FinanceEntry $entry, FinanceService $finance): RedirectResponse
    {
        $this->authorize('updateFinance', $project);
        abort_unless($entry->project_id === $project->id, 404);

        if ($source = $entry->source()) {
            return redirect($source['url'])->with('error', FinanceTransactionController::LINKED_MESSAGE);
        }

        $finance->updateEntry($entry, $request->validated(), $request->user());

        return back()->with('success', 'Transaksi keuangan proyek berhasil diperbarui.');
    }

    public function destroyEntry(Project $project, FinanceEntry $entry): RedirectResponse
    {
        $this->authorize('updateFinance', $project);
        abort_unless($entry->project_id === $project->id && ! $entry->isLockedToSource(), 404);

        $entry->delete();

        return back()->with('success', 'Transaksi keuangan proyek berhasil dihapus.');
    }
}
