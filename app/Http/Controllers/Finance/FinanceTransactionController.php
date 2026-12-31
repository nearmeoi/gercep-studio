<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveFinanceEntryRequest;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use App\Services\FinanceService;
use App\Support\PrivateStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceTransactionController extends Controller
{
    public const LINKED_MESSAGE = 'Transaksi ini berasal dari dokumen lain. Ubah lewat dokumen ini agar angkanya tetap sama.';

    public function index(Request $request): View
    {
        $base = $this->filteredQuery($request);
        $entries = (clone $base)
            ->with(['project:id,name', 'category:id,name', 'user:id,name', 'account:id,name'])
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
            'accounts' => FinanceAccount::query()->orderBy('name')->get(['id', 'name']),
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

    public function edit(FinanceEntry $entry): View|RedirectResponse
    {
        if ($source = $entry->source()) {
            return redirect($source['url'])->with('error', self::LINKED_MESSAGE);
        }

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
        if ($source = $entry->source()) {
            return redirect($source['url'])->with('error', self::LINKED_MESSAGE);
        }

        $finance->updateEntry($entry, $request->validated(), $request->user());

        return redirect()
            ->route('finance.transactions.index', ['project_id' => $entry->project_id])
            ->with('success', 'Transaksi keuangan berhasil diperbarui.');
    }

    public function destroy(Request $request, FinanceEntry $entry): RedirectResponse
    {
        $projectId = $entry->project_id;
        $source = $entry->source();

        if ($entry->isLockedToSource()) {
            return redirect($source['url'])->with('error', self::LINKED_MESSAGE);
        }

        $entry->delete();

        // Dihapus dari halaman dokumennya: kembali ke sana.
        if ($source && $request->boolean('kembali')) {
            return redirect($source['url'])->with('success', 'Pembayaran dihapus dan sisanya dihitung ulang.');
        }

        return redirect()
            ->route('finance.transactions.index', ['project_id' => $projectId])
            ->with('success', 'Transaksi keuangan berhasil dihapus.');
    }

    /** Kwitansi hanya untuk uang yang diterima. */
    public function receipt(FinanceEntry $entry): View
    {
        abort_unless($entry->isIncome(), 404);

        return view('finance.transactions.receipt', [
            'entry' => $entry->load(['invoice.client', 'project.client', 'account']),
            'company' => Setting::values(),
        ]);
    }

    public function proof(FinanceEntry $entry): StreamedResponse
    {
        abort_unless($entry->proof_path && PrivateStorage::disk()->exists($entry->proof_path), 404);

        return PrivateStorage::disk()->download($entry->proof_path, $entry->proof_name ?: basename($entry->proof_path));
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request)
            ->with(['project:id,name', 'category:id,name', 'user:id,name', 'account:id,name'])
            ->orderBy('entry_date')
            ->orderBy('id');

        $filename = 'transaksi-keuangan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Tanggal', 'Jenis', 'Kategori', 'Label', 'Proyek', 'Nominal (Rp)', 'Rekening', 'Anggota', 'Catatan']);

            $query->chunk(200, function ($entries) use ($output): void {
                foreach ($entries as $entry) {
                    fputcsv($output, [
                        $entry->entry_date?->format('Y-m-d'),
                        $entry->type_label,
                        $entry->category?->name,
                        $entry->label,
                        $entry->project?->name ?? 'Non-proyek',
                        $entry->nominal,
                        $entry->account?->name,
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
                    $query->whereLike('label', $term)
                        ->orWhereLike('notes', $term)
                        ->orWhereHas('project', fn (Builder $project) => $project->whereLike('name', $term))
                        ->orWhereHas('category', fn (Builder $category) => $category->whereLike('name', $term))
                        ->orWhereHas('user', fn (Builder $user) => $user->whereLike('name', $term));
                });
            })
            ->when($filters['type'] !== '', fn (Builder $query) => $query->where('type', $filters['type']))
            ->when($filters['project_id'] === 'none', fn (Builder $query) => $query->whereNull('project_id'))
            ->when(is_int($filters['project_id']), fn (Builder $query) => $query->where('project_id', $filters['project_id']))
            ->when($filters['category_id'] !== null, fn (Builder $query) => $query->where('finance_category_id', $filters['category_id']))
            ->when($filters['account_id'] === 'none', fn (Builder $query) => $query->withoutAccount())
            ->when(is_int($filters['account_id']), fn (Builder $query) => $query->where('account_id', $filters['account_id']))
            ->when($filters['date_from'] !== '', fn (Builder $query) => $query->whereDate('entry_date', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn (Builder $query) => $query->whereDate('entry_date', '<=', $filters['date_to']));
    }

    /**
     * @return array{q: string, type: string, project_id: int|string|null, category_id: int|null, account_id: int|string|null, date_from: string, date_to: string}
     */
    private function filters(Request $request): array
    {
        $type = (string) $request->query('type', '');
        $project = $request->query('project_id');
        $account = $request->query('account_id');

        return [
            'q' => trim((string) $request->query('q', '')),
            'type' => array_key_exists($type, FinanceEntry::TYPES) ? $type : '',
            'project_id' => $project === 'none' ? 'none' : (ctype_digit((string) $project) ? (int) $project : null),
            'category_id' => ctype_digit((string) $request->query('category_id')) ? (int) $request->query('category_id') : null,
            'account_id' => $account === 'none' ? 'none' : (ctype_digit((string) $account) ? (int) $account : null),
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
        ];
    }
}
