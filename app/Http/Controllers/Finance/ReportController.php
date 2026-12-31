<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Services\FinanceReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly FinanceReportService $reports) {}

    public function profitLoss(Request $request): View|StreamedResponse
    {
        $year = $request->integer('tahun');
        $year = $year >= 2000 && $year <= 2100 ? $year : today()->year;
        $report = $this->reports->profitLoss($year);

        if ($request->boolean('unduh')) {
            $rows = [['Laba rugi '.$year, ...array_values($report['months']), 'Total']];

            foreach (['income' => 'Pemasukan', 'expense' => 'Pengeluaran'] as $key => $label) {
                foreach ($report[$key] as $category => $months) {
                    $rows[] = [$label.': '.$category, ...array_values($months), array_sum($months)];
                }

                $rows[] = ['Total '.strtolower($label), ...array_values($report[$key.'_total']), array_sum($report[$key.'_total'])];
            }

            $rows[] = ['Laba bersih', ...array_values($report['profit']), array_sum($report['profit'])];

            return $this->csv('laba-rugi-'.$year, $rows);
        }

        return view('finance.reports.profit-loss', compact('year', 'report'));
    }

    public function cashFlow(Request $request): View|StreamedResponse
    {
        $dates = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], ['sampai.after_or_equal' => 'Tanggal akhir harus setelah tanggal awal.']);

        $from = Carbon::parse($dates['dari'] ?? today()->startOfMonth())->startOfDay();
        $to = Carbon::parse($dates['sampai'] ?? $from->copy()->max(today()))->startOfDay();
        $report = $this->reports->cashFlow($from, $to);

        if ($request->boolean('unduh')) {
            return $this->csv('arus-kas-'.$from->format('Ymd').'-'.$to->format('Ymd'), [
                ['Rekening', 'Saldo awal', 'Masuk', 'Keluar', 'Pindah dana', 'Saldo akhir'],
                ...$report['rows']->map(fn (array $row): array => array_values($row))->all(),
                ['Total', ...array_values($report['total'])],
            ]);
        }

        return view('finance.reports.cash-flow', compact('from', 'to', 'report'));
    }

    public function budget(Request $request): View
    {
        $month = $this->month((string) $request->query('bulan'));
        $rows = $this->reports->budget($month);

        return view('finance.reports.budget', [
            'month' => $month,
            'rows' => $rows,
            'totalBudget' => $rows->sum('budget'),
            'totalActual' => $rows->sum('actual'),
            'previousExists' => Budget::query()->where('period', $month->copy()->subMonth()->format('Y-m'))->exists(),
        ]);
    }

    public function updateBudget(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
            'budgets' => ['required', 'array'],
            'budgets.*' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
        ], ['budgets.*.integer' => 'Anggaran harus berupa rupiah bulat.']);

        $known = $this->reports->budget($this->month($data['bulan']))->pluck('category.id');

        foreach ($known as $id) {
            if (! array_key_exists($id, $data['budgets'])) {
                continue;
            }

            $key = ['finance_category_id' => $id, 'period' => $data['bulan']];
            $nominal = (int) $data['budgets'][$id];

            $nominal > 0
                ? Budget::updateOrCreate($key, ['nominal' => $nominal])
                : Budget::query()->where($key)->delete();
        }

        return redirect()->route('finance.budget', ['bulan' => $data['bulan']])->with('success', 'Anggaran tersimpan.');
    }

    /** Isi anggaran yang masih kosong dari bulan sebelumnya. */
    public function copyBudget(Request $request): RedirectResponse
    {
        $period = $request->validate(['bulan' => ['required', 'date_format:Y-m']])['bulan'];
        $previous = $this->month($period)->subMonth()->format('Y-m');

        foreach (Budget::query()->where('period', $previous)->get() as $budget) {
            Budget::firstOrCreate(['finance_category_id' => $budget->finance_category_id, 'period' => $period], ['nominal' => $budget->nominal]);
        }

        return redirect()->route('finance.budget', ['bulan' => $period])->with('success', 'Anggaran bulan lalu disalin.');
    }

    private function month(string $value): Carbon
    {
        return preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $value)
            ? Carbon::createFromFormat('!Y-m', $value)
            : today()->startOfMonth();
    }

    /**
     * @param  array<int, array<int, string|int>>  $rows
     */
    private function csv(string $name, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($output, $row);
            }

            fclose($output);
        }, $name.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
