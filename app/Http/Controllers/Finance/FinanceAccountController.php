<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceAccount;
use App\Models\FinanceEntry;
use App\Models\FinanceTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceAccountController extends Controller
{
    public function index(): View
    {
        $accounts = FinanceAccount::query()
            ->withBalance()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('finance.accounts', [
            'accounts' => $accounts,
            'activeAccounts' => $accounts->where('is_active', true)->values(),
            'total' => $accounts->sum('balance'),
            'transfers' => FinanceTransfer::query()
                ->with(['fromAccount:id,name', 'toAccount:id,name'])
                ->latest('transfer_date')
                ->latest('id')
                ->paginate(10),
            'unassignedCount' => FinanceEntry::query()->withoutAccount()->count(),
            'unassignedNet' => (int) FinanceEntry::query()->withoutAccount()->where('type', FinanceEntry::TYPE_MASUK)->sum('nominal')
                - (int) FinanceEntry::query()->withoutAccount()->where('type', FinanceEntry::TYPE_KELUAR)->sum('nominal'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        FinanceAccount::create($this->validated($request));

        return $this->back('Rekening berhasil ditambahkan.');
    }

    public function update(Request $request, FinanceAccount $account): RedirectResponse
    {
        $account->update($this->validated($request, $account));

        return $this->back('Rekening berhasil diperbarui.');
    }

    public function destroy(FinanceAccount $account): RedirectResponse
    {
        if ($account->isUsed()) {
            return redirect()->route('finance.accounts.index')
                ->with('error', 'Rekening ini sudah punya riwayat. Nonaktifkan saja agar tidak muncul di pilihan.');
        }

        $account->delete();

        return $this->back('Rekening berhasil dihapus.');
    }

    /** Pasangkan transaksi lama, yang dicatat sebelum ada rekening, sekaligus. */
    public function assign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'account_id' => ['required', 'integer', Rule::exists('finance_accounts', 'id')->where('is_active', true)],
        ]);

        $count = FinanceEntry::query()->withoutAccount()->update([
            'account_id' => $data['account_id'],
            'updated_by' => $request->user()->id,
        ]);

        return $this->back($count.' transaksi dipasangkan ke rekening.');
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        $active = Rule::exists('finance_accounts', 'id')->where('is_active', true);

        $data = $request->validateWithBag('transfer', [
            'from_account_id' => ['required', 'integer', $active],
            'to_account_id' => ['required', 'integer', 'different:from_account_id', $active],
            'nominal' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'transfer_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'to_account_id.different' => 'Rekening tujuan harus berbeda dari rekening asal.',
            'transfer_date.before_or_equal' => 'Tanggal pindah dana tidak boleh di masa depan.',
        ]);

        FinanceTransfer::create($data + ['created_by' => $request->user()->id]);

        return $this->back('Pindah dana berhasil dicatat.');
    }

    public function destroyTransfer(FinanceTransfer $transfer): RedirectResponse
    {
        $transfer->delete();

        return $this->back('Catatan pindah dana dihapus.');
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('finance.accounts.index')->with('success', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?FinanceAccount $account = null): array
    {
        $data = $request->validateWithBag($account ? 'account'.$account->id : 'account', [
            'name' => ['required', 'string', 'max:80', Rule::unique('finance_accounts', 'name')->ignore($account?->id)],
            'kind' => ['required', Rule::in(array_keys(FinanceAccount::KINDS))],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'account_number' => ['nullable', 'string', 'max:40'],
            'account_holder' => ['nullable', 'string', 'max:120'],
            'opening_balance' => ['required', 'integer', 'between:-9999999999999,9999999999999'],
        ], [
            'name.unique' => 'Nama rekening ini sudah dipakai.',
        ]);

        // Rekening baru selalu aktif; saklar aktif hanya ada di formulir ubah.
        return $data + ($account ? ['is_active' => $request->boolean('is_active')] : []);
    }
}
