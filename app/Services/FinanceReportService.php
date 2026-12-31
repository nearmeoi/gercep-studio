<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Laporan berbasis kas: dihitung dari uang yang benar-benar masuk dan keluar.
 * Alokasi cadangan tidak dihitung karena uangnya belum dibelanjakan.
 */
class FinanceReportService
{
    /**
     * @return array{months: array<int, string>, income: Collection, expense: Collection, income_total: array<int, int>, expense_total: array<int, int>, profit: array<int, int>}
     */
    public function profitLoss(int $year): array
    {
        $entries = FinanceEntry::query()
            ->with('category:id,name')
            ->whereIn('type', [FinanceEntry::TYPE_MASUK, FinanceEntry::TYPE_KELUAR])
            ->whereBetween('entry_date', [$year.'-01-01', $year.'-12-31 23:59:59'])
            ->where(fn ($query) => $query
                ->whereNull('finance_category_id')
                ->orWhereHas('category', fn ($category) => $category->where('exclude_from_profit', false)))
            ->get(['type', 'nominal', 'entry_date', 'finance_category_id']);

        $rows = fn (string $type): Collection => $entries
            ->where('type', $type)
            ->groupBy(fn (FinanceEntry $entry): string => $entry->category_name)
            ->map(fn (Collection $group): array => $this->perMonth($group))
            ->sortByDesc(fn (array $months): int => array_sum($months));

        $income = $this->perMonth($entries->where('type', FinanceEntry::TYPE_MASUK));
        $expense = $this->perMonth($entries->where('type', FinanceEntry::TYPE_KELUAR));

        return [
            'months' => collect(range(1, 12))->mapWithKeys(fn (int $month): array => [$month => Carbon::create($year, $month)->translatedFormat('M')])->all(),
            'income' => $rows(FinanceEntry::TYPE_MASUK),
            'expense' => $rows(FinanceEntry::TYPE_KELUAR),
            'income_total' => $income,
            'expense_total' => $expense,
            'profit' => collect($income)->map(fn (int $amount, int $month): int => $amount - $expense[$month])->all(),
        ];
    }

    /**
     * Saldo awal + masuk − keluar ± pindah dana = saldo akhir, per rekening.
     *
     * @return array{rows: Collection, total: array<string, int>, unassigned: array{in: int, out: int}}
     */
    public function cashFlow(Carbon $from, Carbon $to): array
    {
        $before = FinanceAccount::query()->withBalance($from->copy()->subDay()->toDateString())->get()->keyBy('id');

        $rows = FinanceAccount::query()->withBalance($to->toDateString())->orderBy('name')->get()
            ->map(function (FinanceAccount $account) use ($before): array {
                $start = $before[$account->id];

                return [
                    'name' => $account->name,
                    'opening' => $start->balance,
                    'in' => (int) $account->balance_in - (int) $start->balance_in,
                    'out' => (int) $account->balance_out - (int) $start->balance_out,
                    'transfer' => ((int) $account->balance_transfer_in - (int) $account->balance_transfer_out)
                        - ((int) $start->balance_transfer_in - (int) $start->balance_transfer_out),
                    'closing' => $account->balance,
                ];
            });

        $unassigned = fn (string $type): int => (int) FinanceEntry::query()->withoutAccount()->where('type', $type)
            ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->sum('nominal');

        return [
            'rows' => $rows,
            'total' => collect(['opening', 'in', 'out', 'transfer', 'closing'])->mapWithKeys(fn (string $key): array => [$key => $rows->sum($key)])->all(),
            'unassigned' => ['in' => $unassigned(FinanceEntry::TYPE_MASUK), 'out' => $unassigned(FinanceEntry::TYPE_KELUAR)],
        ];
    }

    /**
     * @return Collection<int, array{category: FinanceCategory, budget: int, actual: int, percent: int|null}>
     */
    public function budget(Carbon $month): Collection
    {
        $budgets = Budget::query()->where('period', $month->format('Y-m'))->pluck('nominal', 'finance_category_id');
        $actuals = FinanceEntry::query()
            ->where('type', FinanceEntry::TYPE_KELUAR)
            ->whereDate('entry_date', '>=', $month->copy()->startOfMonth())
            ->whereDate('entry_date', '<=', $month->copy()->endOfMonth())
            ->groupBy('finance_category_id')
            ->selectRaw('finance_category_id, SUM(nominal) as total')
            ->pluck('total', 'finance_category_id');

        return FinanceCategory::query()
            ->whereIn('kind', [FinanceCategory::KIND_KELUAR, FinanceCategory::KIND_SEMUA])
            ->ordered()
            ->get()
            ->map(function (FinanceCategory $category) use ($budgets, $actuals): array {
                $budget = (int) ($budgets[$category->id] ?? 0);
                $actual = (int) ($actuals[$category->id] ?? 0);

                return [
                    'category' => $category,
                    'budget' => $budget,
                    'actual' => $actual,
                    'percent' => $budget > 0 ? (int) round($actual / $budget * 100) : null,
                ];
            });
    }

    /**
     * @return array<int, int>
     */
    private function perMonth(Collection $entries): array
    {
        $sums = $entries->groupBy(fn (FinanceEntry $entry): int => $entry->entry_date->month)->map(fn (Collection $group): int => (int) $group->sum('nominal'));

        return collect(range(1, 12))->mapWithKeys(fn (int $month): array => [$month => $sums[$month] ?? 0])->all();
    }
}
