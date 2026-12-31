<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\Project;
use App\Models\RecurringExpense;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['lunas', 'terlambat'], true) ? $request->query('status') : 'belum';
        $unpaid = fn ($query): int => (int) $query->sum('nominal') - (int) $query->sum('paid_amount');

        return view('finance.bills.index', [
            'status' => $status,
            'bills' => Bill::query()
                ->with(['category:id,name', 'project:id,name'])
                ->when($status === 'lunas', fn ($query) => $query->whereColumn('paid_amount', '>=', 'nominal')->latest('due_date'))
                ->when($status !== 'lunas', fn ($query) => $query->unpaid()->orderBy('due_date'))
                ->when($status === 'terlambat', fn ($query) => $query->whereDate('due_date', '<', today()))
                ->paginate(15)
                ->withQueryString(),
            'stats' => [
                'unpaid' => $unpaid(Bill::unpaid()),
                'unpaid_count' => Bill::unpaid()->count(),
                'soon' => $unpaid(Bill::dueSoon()),
                'soon_count' => Bill::dueSoon()->count(),
                // Biaya tahunan dibagi rata agar terlihat beban sebulannya.
                'monthly' => (int) RecurringExpense::query()->where('is_active', true)->get()
                    ->sum(fn (RecurringExpense $expense): int => $expense->frequency === 'tahunan' ? (int) round($expense->nominal / 12) : $expense->nominal),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new Bill(['due_date' => today()->addDays(7), 'project_id' => $request->integer('project_id') ?: null]));
    }

    public function store(Request $request): RedirectResponse
    {
        $bill = Bill::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('finance.bills.show', $bill)->with('success', 'Tagihan vendor dicatat.');
    }

    public function show(Bill $bill): View
    {
        return view('finance.bills.show', [
            'bill' => $bill->load(['category', 'project:id,name', 'payments.account']),
            'accounts' => FinanceAccount::active()->orderBy('id')->get(),
        ]);
    }

    public function edit(Bill $bill): View|RedirectResponse
    {
        return $bill->paid_amount > 0 ? $this->locked($bill) : $this->form($bill);
    }

    public function update(Request $request, Bill $bill): RedirectResponse
    {
        if ($bill->paid_amount > 0) {
            return $this->locked($bill);
        }

        $bill->update($this->validated($request, $bill));

        return redirect()->route('finance.bills.show', $bill)->with('success', 'Tagihan vendor diperbarui.');
    }

    public function destroy(Bill $bill): RedirectResponse
    {
        if ($bill->payments()->exists()) {
            return $this->locked($bill);
        }

        $bill->delete();

        return redirect()->route('finance.bills.index')->with('success', 'Tagihan vendor dihapus.');
    }

    public function pay(Request $request, Bill $bill, FinanceService $finance): RedirectResponse
    {
        $finance->payBill($bill, $request->validate(InvoiceController::paymentRules(), InvoiceController::paymentMessages()), $request->user());

        return redirect()->route('finance.bills.show', $bill)
            ->with('success', $bill->refresh()->outstanding() === 0 ? 'Lunas. Saldo rekening sudah diperbarui.' : 'Pembayaran sebagian tercatat.');
    }

    private function locked(Bill $bill): RedirectResponse
    {
        return redirect()->route('finance.bills.show', $bill)
            ->with('error', 'Tagihan ini sudah punya pembayaran. Hapus pembayarannya dulu bila memang keliru.');
    }

    private function form(Bill $bill): View
    {
        return view('finance.bills.form', [
            'bill' => $bill,
            'categories' => FinanceCategory::forExpense()->ordered()->get(),
            'projects' => Project::query()->orderBy('name')->get(['id', 'name']),
            'vendors' => Bill::query()->distinct()->orderBy('vendor_name')->limit(200)->pluck('vendor_name'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Bill $bill = null): array
    {
        $unique = Rule::unique('bills', 'due_date')
            ->where('recurring_expense_id', $bill?->recurring_expense_id)
            ->ignore($bill?->id);

        return $request->validate([
            'vendor_name' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:160'],
            'nominal' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'due_date' => ['required', 'date', ...($bill?->recurring_expense_id ? [$unique] : [])],
            'finance_category_id' => ['nullable', 'integer', 'exists:finance_categories,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], ['due_date.unique' => 'Biaya rutin ini sudah punya tagihan di tanggal tersebut.']);
    }
}
