<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\EmployeeSalary;
use App\Models\FinanceAccount;
use App\Models\FinanceEntry;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function index(): View
    {
        return view('finance.payroll.index', [
            'runs' => PayrollRun::query()->withCount('items')->withSum('items', 'net')->orderByDesc('period')->paginate(12),
            'users' => User::query()->active()->with('salary')->orderBy('name')->get(),
            'suggestedPeriod' => PayrollRun::query()->where('period', now()->format('Y-m'))->exists()
                ? now()->startOfMonth()->addMonth()->format('Y-m')
                : now()->format('Y-m'),
        ]);
    }

    public function updateSalaries(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('salaries', [
            'salaries' => ['required', 'array'],
            'salaries.*.base_salary' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'salaries.*.allowance' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'salaries.*.bank_detail' => ['nullable', 'string', 'max:160'],
        ], ['salaries.*.*.integer' => 'Gaji dan tunjangan harus berupa rupiah bulat.']);

        $known = User::query()->active()->whereKey(array_keys($data['salaries']))->pluck('id');

        DB::transaction(function () use ($data, $known): void {
            foreach ($known as $id) {
                EmployeeSalary::updateOrCreate(['user_id' => $id], [
                    'base_salary' => (int) ($data['salaries'][$id]['base_salary'] ?? 0),
                    'allowance' => (int) ($data['salaries'][$id]['allowance'] ?? 0),
                    'bank_detail' => $data['salaries'][$id]['bank_detail'] ?? null,
                ]);
            }
        });

        return redirect()->route('finance.payroll.index')->with('success', 'Gaji tetap tersimpan dan dipakai untuk penggajian berikutnya.');
    }

    public function store(Request $request, PayrollService $payroll): RedirectResponse
    {
        $period = $request->validate([
            'period' => ['required', 'date_format:Y-m', Rule::unique('payroll_runs', 'period')],
        ], ['period.unique' => 'Penggajian bulan ini sudah dibuat.'])['period'];

        return redirect()->route('finance.payroll.show', $payroll->open($period, $request->user()))
            ->with('success', 'Draf penggajian dibuat. Tambahkan bonus atau potongan bila ada.');
    }

    public function show(PayrollRun $run): View
    {
        $manual = FinanceEntry::query()
            ->where('type', FinanceEntry::TYPE_KELUAR)
            ->whereNotNull('user_id')
            ->whereNull('payroll_item_id')
            ->whereDate('entry_date', '>=', $run->month())
            ->whereDate('entry_date', '<=', $run->month()->endOfMonth());

        return view('finance.payroll.show', [
            'run' => $run->load(['items.user.salary', 'account']),
            'accounts' => FinanceAccount::active()->orderBy('id')->get(),
            // Gaji yang sudah dicatat manual per proyek bisa terbayar dua kali.
            'manualCount' => (clone $manual)->count(),
            'manualTotal' => (int) $manual->sum('nominal'),
        ]);
    }

    public function update(Request $request, PayrollRun $run): RedirectResponse
    {
        abort_unless($run->isDraft(), 404);

        $amount = ['nullable', 'integer', 'min:0', 'max:9999999999'];
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.base_salary' => $amount,
            'items.*.allowance' => $amount,
            'items.*.bonus' => $amount,
            'items.*.deduction' => $amount,
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ], ['items.*.*.integer' => 'Semua nominal harus berupa rupiah bulat.']);

        DB::transaction(function () use ($run, $data): void {
            foreach ($run->items()->whereKey(array_keys($data['items']))->get() as $item) {
                $values = $data['items'][$item->id];
                $item->update(collect(['base_salary', 'allowance', 'bonus', 'deduction'])
                    ->mapWithKeys(fn (string $key): array => [$key => (int) ($values[$key] ?? 0)])
                    ->all() + ['notes' => $values['notes'] ?? null]);
            }
        });

        return back()->with('success', 'Perubahan gaji tersimpan.');
    }

    public function pay(Request $request, PayrollRun $run, PayrollService $payroll): RedirectResponse
    {
        $data = $request->validate(Arr::only(InvoiceController::paymentRules(), ['entry_date', 'account_id']), InvoiceController::paymentMessages());

        $payroll->pay($run, (int) $data['account_id'], $data['entry_date'], $request->user());

        return back()->with('success', 'Gaji '.$run->period_label.' dibayar. Slip sudah bisa dibuka tiap anggota di profilnya.');
    }

    public function reopen(PayrollRun $run, PayrollService $payroll): RedirectResponse
    {
        abort_if($run->isDraft(), 404);

        $payroll->reopen($run);

        return back()->with('success', 'Pembayaran dibatalkan. Saldo rekening kembali dan gaji menjadi draf.');
    }

    public function destroyItem(PayrollRun $run, PayrollItem $item): RedirectResponse
    {
        abort_unless($run->isDraft() && $item->payroll_run_id === $run->id, 404);

        $item->delete();

        return back()->with('success', 'Anggota dikeluarkan dari penggajian bulan ini.');
    }

    public function destroy(PayrollRun $run): RedirectResponse
    {
        abort_unless($run->isDraft(), 404);

        $run->delete();

        return redirect()->route('finance.payroll.index')->with('success', 'Draf penggajian dihapus.');
    }
}
