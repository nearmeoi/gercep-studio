<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\ExpenseClaim;
use App\Models\FinanceAccount;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClaimApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), ExpenseClaim::STATUSES)
            ? (string) $request->query('status')
            : ExpenseClaim::STATUS_DIAJUKAN;

        return view('finance.claims', [
            'status' => $status,
            'claims' => ExpenseClaim::query()
                ->with(['user:id,name', 'project:id,name', 'decider:id,name'])
                ->where('status', $status)
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'counts' => ExpenseClaim::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'accounts' => FinanceAccount::active()->orderBy('id')->get(),
        ]);
    }

    public function decide(Request $request, ExpenseClaim $claim): RedirectResponse
    {
        // Persetujuan yang keliru masih bisa ditolak selama uangnya belum diganti.
        abort_unless($claim->canBeDecidedBy($request->user()), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in([ExpenseClaim::STATUS_DISETUJUI, ExpenseClaim::STATUS_DITOLAK])],
            'decision_note' => ['nullable', 'required_if:status,'.ExpenseClaim::STATUS_DITOLAK, 'string', 'max:255'],
        ], ['decision_note.required_if' => 'Tulis alasan penolakan agar pengaju tahu apa yang kurang.']);

        $claim->update($data + ['decided_by' => $request->user()->id, 'decided_at' => now()]);

        return back()->with('success', $claim->status === ExpenseClaim::STATUS_DISETUJUI
            ? 'Pengajuan disetujui. Lanjutkan dengan mengganti uangnya.'
            : 'Pengajuan ditolak beserta alasannya.');
    }

    public function pay(Request $request, ExpenseClaim $claim, FinanceService $finance): RedirectResponse
    {
        $data = $request->validate(Arr::except(InvoiceController::paymentRules(), 'nominal'), InvoiceController::paymentMessages());

        $finance->payClaim($claim, $data, $request->user());

        return back()->with('success', 'Penggantian biaya tercatat sebagai pengeluaran.');
    }
}
