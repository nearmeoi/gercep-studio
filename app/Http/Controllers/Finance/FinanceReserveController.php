<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFinanceReserveRequest;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\Project;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceReserveController extends Controller
{
    public function index(Request $request): View
    {
        $entries = FinanceEntry::query()
            ->where('type', FinanceEntry::TYPE_ALOKASI)
            ->with(['project:id,name,nilai_kontrak,status', 'category:id,name'])
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->get();

        $categories = FinanceCategory::query()
            ->where('kind', FinanceCategory::KIND_ALOKASI)
            ->ordered()
            ->get(['id', 'name']);

        $projects = Project::query()
            ->orderBy('name')
            ->get(['id', 'name', 'nilai_kontrak']);

        $totals = [
            'all' => (int) $entries->sum('nominal'),
            'garansi' => (int) $entries->filter(fn (FinanceEntry $entry): bool => str_contains(mb_strtolower($entry->category?->name ?? ''), 'garansi'))->sum('nominal'),
            'pajak' => (int) $entries->filter(fn (FinanceEntry $entry): bool => str_contains(mb_strtolower($entry->category?->name ?? ''), 'pajak'))->sum('nominal'),
            'count' => $entries->count(),
        ];

        return view('finance.reserves', [
            'entries' => $entries,
            'categories' => $categories,
            'projects' => $projects,
            'totals' => $totals,
            'selectedProject' => $request->integer('project_id') ?: null,
        ]);
    }

    public function store(StoreFinanceReserveRequest $request, FinanceService $finance): RedirectResponse
    {
        $data = $request->validated();
        $project = Project::query()->findOrFail($data['project_id']);
        $percentage = $data['mode'] === 'persen' ? (float) $data['percentage'] : null;

        $finance->createEntry([
            'project_id' => $project->id,
            'finance_category_id' => $data['finance_category_id'],
            'type' => FinanceEntry::TYPE_ALOKASI,
            'label' => $data['label'],
            'nominal' => $data['mode'] === 'nominal' ? (int) $data['nominal'] : 0,
            'entry_date' => $data['entry_date'],
            'notes' => $data['notes'] ?? null,
            'percentage' => $percentage,
        ], $request->user(), $project);

        return redirect()
            ->route('finance.reserves.index')
            ->with('success', 'Cadangan berhasil ditambahkan.');
    }

    public function destroy(FinanceEntry $entry): RedirectResponse
    {
        abort_unless($entry->type === FinanceEntry::TYPE_ALOKASI, 404);

        $entry->delete();

        return redirect()
            ->route('finance.reserves.index')
            ->with('success', 'Cadangan berhasil dihapus.');
    }
}
