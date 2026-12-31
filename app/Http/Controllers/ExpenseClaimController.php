<?php

namespace App\Http\Controllers;

use App\Models\ExpenseClaim;
use App\Models\FinanceCategory;
use App\Models\Project;
use App\Services\FinanceService;
use App\Support\PrivateStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Pengajuan biaya milik sendiri; keputusan ada di Finance\ClaimApprovalController. */
class ExpenseClaimController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('claims.index', [
            'claims' => ExpenseClaim::query()->with('project:id,name')->where('user_id', $user->id)->latest('id')->paginate(10),
            'waiting' => (int) ExpenseClaim::query()->where('user_id', $user->id)
                ->whereIn('status', [ExpenseClaim::STATUS_DIAJUKAN, ExpenseClaim::STATUS_DISETUJUI])->sum('nominal'),
            'projects' => $this->projects($request)->orderBy('name')->get(['id', 'name']),
            'categories' => FinanceCategory::forExpense()->where('name', '!=', 'Gaji Tim')->ordered()->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, FinanceService $finance): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'nominal' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'project_id' => ['nullable', 'integer', Rule::in($this->projects($request)->pluck('id'))],
            'finance_category_id' => ['nullable', 'integer', 'exists:finance_categories,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'proof.required' => 'Lampirkan foto struk atau nota.',
            'proof.mimes' => 'Bukti harus berupa PDF atau gambar.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
            'expense_date.before_or_equal' => 'Tanggal belanja tidak boleh di masa depan.',
        ]);

        $proof = $finance->storeProof($data['proof']);
        unset($data['proof']);

        ExpenseClaim::create($data + $proof + ['user_id' => $request->user()->id]);

        return redirect()->route('claims.index')->with('success', 'Pengajuan terkirim. Anda bisa memantau statusnya di sini.');
    }

    public function destroy(Request $request, ExpenseClaim $claim): RedirectResponse
    {
        abort_unless($claim->user_id === $request->user()->id, 403);

        if (! $claim->isPending()) {
            return back()->with('error', 'Pengajuan yang sudah diputuskan tidak dapat ditarik.');
        }

        $claim->delete();

        return redirect()->route('claims.index')->with('success', 'Pengajuan ditarik kembali.');
    }

    public function proof(Request $request, ExpenseClaim $claim): StreamedResponse
    {
        abort_unless($claim->user_id === $request->user()->id || $request->user()->isFinanceTeam(), 403);
        abort_unless($claim->proof_path && PrivateStorage::disk()->exists($claim->proof_path), 404);

        return PrivateStorage::disk()->download($claim->proof_path, $claim->proof_name);
    }

    private function projects(Request $request)
    {
        return Project::query()->visibleTo($request->user())->notArchived();
    }
}
