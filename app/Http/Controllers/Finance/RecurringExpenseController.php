<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceCategory;
use App\Models\RecurringExpense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecurringExpenseController extends Controller
{
    public function index(): View
    {
        return view('finance.bills.recurring', [
            'expenses' => RecurringExpense::query()->with('category:id,name')->orderByDesc('is_active')->orderBy('next_due_date')->get(),
            'categories' => FinanceCategory::forExpense()->ordered()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        RecurringExpense::create($this->validated($request) + ['created_by' => $request->user()->id]);
        RecurringExpense::generateDueBills();

        return $this->back('Biaya rutin ditambahkan. Tagihannya muncul otomatis seminggu sebelum jatuh tempo.');
    }

    public function update(Request $request, RecurringExpense $expense): RedirectResponse
    {
        $expense->update($this->validated($request, $expense) + ['is_active' => $request->boolean('is_active')]);

        return $this->back('Biaya rutin diperbarui. Tagihan yang sudah terbit tidak berubah.');
    }

    public function destroy(RecurringExpense $expense): RedirectResponse
    {
        $expense->delete();

        return $this->back('Biaya rutin dihapus. Tagihan yang sudah terbit tetap tersimpan.');
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('finance.recurring.index')->with('success', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?RecurringExpense $expense = null): array
    {
        $data = $request->validateWithBag($expense ? 'recurring'.$expense->id : 'recurring', [
            'title' => ['required', 'string', 'max:160'],
            'vendor_name' => ['required', 'string', 'max:120'],
            'finance_category_id' => ['nullable', 'integer', 'exists:finance_categories,id'],
            'nominal' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'frequency' => ['required', Rule::in(array_keys(RecurringExpense::FREQUENCIES))],
            // Tanggal lampau akan menerbitkan tagihan mundur satu per satu.
            'next_due_date' => ['required', 'date', 'after_or_equal:'.today()->subMonth()->toDateString()],
        ], [
            'next_due_date.after_or_equal' => 'Jatuh tempo berikutnya paling lama sebulan yang lalu.',
        ]);

        $date = Carbon::parse($data['next_due_date']);

        // Jangan ubah tanggal 31 menjadi 28 hanya karena formulir disimpan di bulan Februari.
        $data['anchor_day'] = $expense?->next_due_date->isSameDay($date) ? $expense->anchor_day : $date->day;

        return $data;
    }
}
