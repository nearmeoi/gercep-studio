<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FinanceAccount;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Setting;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $status = array_key_exists($status, Invoice::DISPLAY_STATUSES) ? $status : '';
        $term = trim((string) $request->query('q', ''));

        $invoices = Invoice::query()
            ->with(['client:id,name,company', 'project:id,name'])
            ->when($status !== '', fn ($query) => $query->displayStatus($status))
            ->when($term !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('number', "%{$term}%")
                ->orWhereLike('title', "%{$term}%")
                ->orWhereHas('client', fn ($client) => $client->whereLike('name', "%{$term}%")->orWhereLike('company', "%{$term}%"))))
            ->latest('issue_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $outstanding = fn ($query): int => (int) $query->sum('total') - (int) $query->sum('paid_amount');

        return view('finance.invoices.index', [
            'invoices' => $invoices,
            'status' => $status,
            'term' => $term,
            'stats' => [
                'unpaid' => $outstanding(Invoice::unpaid()),
                'unpaid_count' => Invoice::unpaid()->count(),
                'overdue' => $outstanding(Invoice::overdue()),
                'overdue_count' => Invoice::overdue()->count(),
                'draft_count' => Invoice::query()->where('status', Invoice::STATUS_DRAFT)->count(),
            ],
            'readyMilestones' => Milestone::query()->readyToInvoice()->with('project:id,name')->orderBy('approved_at')->limit(10)->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $milestone = Milestone::query()->with('project')->find($request->integer('milestone_id'));
        $project = $milestone?->project ?? Project::query()->find($request->integer('project_id'));

        return $this->form(new Invoice([
            'client_id' => $project?->client_id ?? ($request->integer('client_id') ?: null),
            'project_id' => $project?->id,
            'milestone_id' => $milestone?->id,
            'account_id' => FinanceAccount::active()->orderBy('id')->value('id'),
            'title' => $milestone ? mb_substr($milestone->title.' — '.$project->name, 0, 160) : '',
            'issue_date' => today(),
            'due_date' => today()->addDays((int) Setting::read('invoice_due_days')),
            'items' => [[
                'description' => $milestone->title ?? '',
                'quantity' => 1,
                'price' => $milestone->amount ?? 0,
            ]],
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $invoice = Invoice::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('finance.invoices.show', $invoice)
            ->with('success', "Tagihan {$invoice->number} tersimpan sebagai draf. Periksa, lalu tandai terkirim.");
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['client', 'project:id,name', 'milestone', 'account', 'payments.account']);

        return view('finance.invoices.show', [
            'invoice' => $invoice,
            'accounts' => FinanceAccount::active()->orderBy('name')->get(),
        ]);
    }

    public function edit(Invoice $invoice): View|RedirectResponse
    {
        return $invoice->isDraft() ? $this->form($invoice) : $this->locked($invoice);
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        if (! $invoice->isDraft()) {
            return $this->locked($invoice);
        }

        $invoice->update($this->validated($request, $invoice));

        return redirect()->route('finance.invoices.show', $invoice)->with('success', 'Tagihan berhasil diperbarui.');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        if (! $invoice->isDraft()) {
            return $this->locked($invoice);
        }

        $invoice->delete();

        return redirect()->route('finance.invoices.index')->with('success', 'Draf tagihan dihapus.');
    }

    public function send(Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->isDraft(), 404);

        if ($invoice->total === 0) {
            return back()->with('error', 'Tagihan masih Rp 0. Isi harganya lebih dulu.');
        }

        $invoice->update(['status' => Invoice::STATUS_TERKIRIM]);

        return back()->with('success', 'Tagihan ditandai terkirim dan masuk daftar piutang.');
    }

    public function cancel(Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->status === Invoice::STATUS_TERKIRIM, 404);

        if ($invoice->payments()->exists()) {
            return back()->with('error', 'Tagihan ini sudah menerima pembayaran. Hapus pembayarannya dulu bila memang keliru.');
        }

        $invoice->update(['status' => Invoice::STATUS_BATAL]);

        return back()->with('success', 'Tagihan dibatalkan dan keluar dari daftar piutang.');
    }

    public function pay(Request $request, Invoice $invoice, FinanceService $finance): RedirectResponse
    {
        $finance->payInvoice($invoice, $request->validate(self::paymentRules(), self::paymentMessages()), $request->user());

        $paid = $invoice->refresh()->outstanding() === 0;

        return redirect()->route('finance.invoices.show', $invoice)
            ->with('success', $paid ? 'Lunas! Pembayaran tercatat di transaksi.' : 'Pembayaran tercatat. Sisa tagihan diperbarui.');
    }

    public function print(Invoice $invoice): View
    {
        $invoice->load(['client', 'project:id,name', 'account']);

        return view('finance.invoices.print', ['invoice' => $invoice, 'company' => Setting::values()]);
    }

    /**
     * Aturan bersama untuk semua formulir "catat pembayaran".
     *
     * @return array<string, array<int, mixed>>
     */
    public static function paymentRules(): array
    {
        return [
            'nominal' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'entry_date' => ['required', 'date', 'before_or_equal:today'],
            'account_id' => ['required', 'integer', 'exists:finance_accounts,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function paymentMessages(): array
    {
        return [
            'account_id.required' => 'Pilih rekening yang dipakai.',
            'entry_date.before_or_equal' => 'Tanggal pembayaran tidak boleh di masa depan.',
            'proof.mimes' => 'Bukti harus berupa PDF atau gambar.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
        ];
    }

    private function locked(Invoice $invoice): RedirectResponse
    {
        return redirect()->route('finance.invoices.show', $invoice)
            ->with('error', 'Tagihan yang sudah terkirim tidak bisa diubah. Batalkan lalu buat yang baru bila ada kesalahan.');
    }

    private function form(Invoice $invoice): View
    {
        return view('finance.invoices.form', [
            'invoice' => $invoice,
            'clients' => Client::query()->orderBy('name')->get(['id', 'name', 'company']),
            'projects' => Project::query()->orderBy('name')->get(['id', 'name', 'client_id']),
            'milestones' => Milestone::query()
                ->where(fn ($query) => $query
                    ->whereDoesntHave('invoices', fn ($other) => $other->notCancelled())
                    ->orWhere('id', $invoice->milestone_id))
                ->orderBy('sort_order')
                ->get(['id', 'project_id', 'title', 'amount']),
            'accounts' => FinanceAccount::query()
                ->where(fn ($query) => $query->active()->orWhere('id', $invoice->account_id))
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Invoice $invoice = null): array
    {
        $data = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id', 'required_with:milestone_id'],
            'milestone_id' => ['nullable', 'integer', 'exists:milestones,id'],
            'account_id' => ['nullable', 'integer', 'exists:finance_accounts,id'],
            'title' => ['required', 'string', 'max:160'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] + Invoice::lineItemRules(), [
            'client_id.required' => 'Pilih klien yang ditagih.',
            'due_date.after_or_equal' => 'Jatuh tempo tidak boleh sebelum tanggal tagihan.',
        ] + Invoice::lineItemMessages());

        $data += ['project_id' => null, 'milestone_id' => null];
        $project = $data['project_id'] ? Project::query()->find($data['project_id']) : null;

        if ($project?->client_id && $project->client_id !== (int) $data['client_id']) {
            throw ValidationException::withMessages(['project_id' => 'Proyek ini milik klien lain.']);
        }

        if ($data['milestone_id']) {
            $milestone = Milestone::query()->find($data['milestone_id']);

            if ($milestone->project_id !== $project?->id) {
                throw ValidationException::withMessages(['milestone_id' => 'Tahap ini bukan bagian dari proyek yang dipilih.']);
            }

            if ($milestone->invoices()->notCancelled()->whereKeyNot($invoice?->id ?? 0)->exists()) {
                throw ValidationException::withMessages(['milestone_id' => 'Tahap ini sudah punya tagihan.']);
            }
        }

        return $data;
    }
}
