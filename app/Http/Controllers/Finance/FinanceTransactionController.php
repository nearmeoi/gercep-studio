<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveFinanceEntryRequest;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\Project;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $base = $this->filteredQuery($request);
        $entries = (clone $base)
            ->with(['project:id,name', 'category:id,name', 'user:id,name'])
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'inflow' => (int) (clone $base)->where('type', FinanceEntry::TYPE_MASUK)->sum('nominal'),
            'outflow' => (int) (clone $base)->where('type', FinanceEntry::TYPE_KELUAR)->sum('nominal'),
            'allocation' => (int) (clone $base)->where('type', FinanceEntry::TYPE_ALOKASI)->sum('nominal'),
            'count' => (clone $base)->count(),
        ];

        $projects = Project::query()->orderBy('name')->get(['id', 'name']);
        $categories = FinanceCategory::query()->ordered()->get(['id', 'name', 'kind']);

        return view('finance.transactions.index', [
            'entries' => $entries,
            'totals' => $totals,
            'projects' => $projects,
            'categories' => $categories,
            'filters' => $this->filters($request),
        ]);
    }

    public function create(Request $request): View
    {
        $entry = new FinanceEntry([
            'type' => FinanceEntry::TYPE_MASUK,
            'entry_date' => today(),
            'project_id' => $request->integer('project_id') ?: null,
        ]);

        return view('finance.transactions.form', [
            'entry' => $entry,
            'projects' => Project::query()->orderBy('name')->get(['id', 'name', 'nilai_kontrak']),
            'categories' => FinanceCategory::query()->ordered()->get(['id', 'name', 'kind']),
            'users' => User::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(SaveFinanceEntryRequest $request, FinanceService $finance): RedirectResponse
    {
        $entry = $finance->createEntry($request->validated(), $request->user());

        return redirect()
            ->route('finance.transactions.index', ['project_id' => $entry->project_id])
            ->with('success', 'Transaksi keuangan berhasil ditambahkan.');
    }

    public function edit(FinanceEntry $entry): View
    {
        $entry->load(['project:id,name', 'category:id,name', 'user:id,name']);

        return view('finance.transactions.form', [
            'entry' => $entry,
            'projects' => Project::query()->orderBy('name')->get(['id', 'name', 'nilai_kontrak']),
            'categories' => FinanceCategory::query()->ordered()->get(['id', 'name', 'kind']),
            'users' => User::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(SaveFinanceEntryRequest $request, FinanceEntry $entry, FinanceService $finance): RedirectResponse
    {
        $finance->updateEntry($entry, $request->validated(), $request->user());

        return redirect()
            ->route('finance.transactions.index', ['project_id' => $entry->project_id])
            ->with('success', 'Transaksi keuangan berhasil diperbarui.');
    }

    public function destroy(FinanceEntry $entry): RedirectResponse
    {
        $projectId = $entry->project_id;
        $entry->delete();

        return redirect()
            ->route('finance.transactions.index', ['project_id' => $projectId])
            ->with('success', 'Transaksi keuangan berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request)
            ->with(['project:id,name', 'category:id,name', 'user:id,name'])
            ->orderBy('entry_date')
            ->orderBy('id');

        $filename = 'transaksi-keuangan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Tanggal', 'Jenis', 'Kategori', 'Label', 'Proyek', 'Nominal (Rp)', 'Anggota', 'Catatan']);

            $query->chunk(200, function ($entries) use ($output): void {
                foreach ($entries as $entry) {
                    fputcsv($output, [
                        $entry->entry_date?->format('Y-m-d'),
                        $entry->type_label,
                        $entry->category?->name,
                        $entry->label,
                        $entry->project?->name ?? 'Non-proyek',
                        $entry->nominal,
                        $entry->user?->name,
                        $entry->notes,
                    ]);
                }
            });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(Request $request): Builder
    {
        $filters = $this->filters($request);

        return FinanceEntry::query()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('label', 'like', $term)
                        ->orWhere('notes', 'like', $term)
                        ->orWhereHas('project', fn (Builder $project) => $project->where('name', 'like', $term))
                        ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $term))
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $term));
                });
            })
            ->when($filters['type'] !== '', fn (Builder $query) => $query->where('type', $filters['type']))
            ->when($filters['project_id'] === 'none', fn (Builder $query) => $query->whereNull('project_id'))
            ->when(is_int($filters['project_id']), fn (Builder $query) => $query->where('project_id', $filters['project_id']))
            ->when($filters['category_id'] !== null, fn (Builder $query) => $query->where('finance_category_id', $filters['category_id']))
            ->when($filters['date_from'] !== '', fn (Builder $query) => $query->whereDate('entry_date', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn (Builder $query) => $query->whereDate('entry_date', '<=', $filters['date_to']));
    }

    /**
     * @return array{q: string, type: string, project_id: int|string|null, category_id: int|null, date_from: string, date_to: string}
     */
    private function filters(Request $request): array
    {
        $type = (string) $request->query('type', '');
        $project = $request->query('project_id');

        return [
            'q' => trim((string) $request->query('q', '')),
            'type' => array_key_exists($type, FinanceEntry::TYPES) ? $type : '',
            'project_id' => $project === 'none' ? 'none' : (ctype_digit((string) $project) ? (int) $project : null),
            'category_id' => ctype_digit((string) $request->query('category_id')) ? (int) $request->query('category_id') : null,
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
        ];
    }
}
