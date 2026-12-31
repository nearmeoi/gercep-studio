<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Client;
use App\Models\ExpenseClaim;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use App\Support\PrivateStorage;
use App\Support\Rupiah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceService
{
    /**
     * @return array<string, int|float|null>
     */
    public function summarize(int $contract, Collection $entries, ?int $referral = null): array
    {
        $summary = $this->summarizeTotals(
            $contract,
            (int) $entries->where('type', FinanceEntry::TYPE_MASUK)->sum('nominal'),
            (int) $entries->where('type', FinanceEntry::TYPE_KELUAR)->sum('nominal'),
            (int) $entries->where('type', FinanceEntry::TYPE_ALOKASI)->sum('nominal'),
            $referral,
        );

        $summary['entries_count'] = $entries->count();

        return $summary;
    }

    /**
     * @return array<string, int|float|null>
     */
    public function summarizeTotals(int $contract, int $inflow, int $outflow, int $allocation, ?int $referral = null): array
    {
        $expense = $outflow + $allocation;
        $profit = $contract - $expense - ($referral ?? 0);

        return [
            'contract' => $contract,
            'inflow' => $inflow,
            'outflow' => $outflow,
            'allocation' => $allocation,
            'expense' => $expense,
            'referral' => $referral,
            'profit' => $profit,
            'outstanding' => max(0, $contract - $inflow),
            'paid_percent' => $contract > 0 ? min(100, (int) round(($inflow / $contract) * 100)) : 0,
            'profit_percent' => $contract > 0 ? round(($profit / $contract) * 100, 1) : 0.0,
            'entries_count' => 0,
        ];
    }

    /**
     * RAB dibanding uang yang sudah keluar. Komisi referral dan cadangan punya
     * bagiannya sendiri, jadi tidak dihitung di sini.
     *
     * @return array{team: Collection<int, array{user_id: int, name: string, planned: int, spent: int, left: int}>, costs: Collection<int, array{description: string, amount: int}>, costs_planned: int, costs_spent: int, planned: int, spent: int, profit: int}
     */
    public function budgetProgress(Project $project): array
    {
        $quote = $project->quote;
        $spending = $project->financeEntries->where('type', FinanceEntry::TYPE_KELUAR)->whereNull('commission_client_id');
        $paid = $spending->whereNotNull('user_id')->groupBy('user_id')->map->sum('nominal');
        $planned = $quote->budgetTeam()->pluck('amount', 'user_id');
        $roles = $quote->budgetTeam()->pluck('role', 'user_id');
        // Anggota yang dibayar tanpa ada di RAB tetap tampil supaya totalnya jujur.
        $names = User::query()->whereKey($planned->keys()->merge($paid->keys())->unique())->orderBy('name')->pluck('name', 'id');

        $team = $names->map(fn (string $name, int $id): array => [
            'user_id' => $id,
            'name' => $name,
            'role' => $roles[$id] ?? null,
            'planned' => (int) ($planned[$id] ?? 0),
            'spent' => (int) ($paid[$id] ?? 0),
            'left' => max(0, (int) ($planned[$id] ?? 0) - (int) ($paid[$id] ?? 0)),
        ])->values();

        return [
            'team' => $team,
            'costs' => $quote->budgetCosts(),
            'costs_planned' => (int) $quote->budgetCosts()->sum('amount'),
            'costs_spent' => (int) $spending->whereNull('user_id')->sum('nominal'),
            'planned' => $quote->budget_total,
            'spent' => (int) $spending->sum('nominal'),
            'profit' => $quote->plannedProfit(),
        ];
    }

    /**
     * @return array<string, int|float|null>
     */
    public function forAggregatedProject(Project $project): array
    {
        $referral = $project->referralCommissionAmount();

        return $this->summarizeTotals(
            (int) $project->nilai_kontrak,
            (int) ($project->finance_inflow_total ?? 0),
            (int) ($project->finance_outflow_total ?? 0),
            (int) ($project->finance_allocation_total ?? 0),
            $referral === null ? null : (int) round($referral),
        );
    }

    /**
     * @return array<string, int|float|null>
     */
    public function forProject(Project $project, ?Collection $entries = null): array
    {
        $entries ??= $project->financeEntries()->get();
        $referral = $project->referralCommissionAmount();

        return $this->summarize(
            (int) $project->nilai_kontrak,
            $entries,
            $referral === null ? null : (int) round($referral),
        );
    }

    /**
     * @param  Collection<int, Project>  $projects  Projects loaded with finance totals.
     * @param  Collection<int, FinanceEntry>  $globalEntries
     * @return array<string, int|float|null>
     */
    public function overview(Collection $projects, Collection $globalEntries): array
    {
        $contract = (int) $projects->sum('nilai_kontrak');
        $projectInflow = (int) $projects->sum('finance_inflow_total');

        $inflow = $projectInflow + (int) $globalEntries->where('type', FinanceEntry::TYPE_MASUK)->sum('nominal');
        // Komisi sudah dipotong dari laba proyek; transaksi bayarnya jangan dihitung lagi.
        $outflow = (int) $projects->sum('finance_outflow_total')
            + (int) $globalEntries->where('type', FinanceEntry::TYPE_KELUAR)->whereNull('commission_client_id')->sum('nominal');
        $allocation = (int) $projects->sum('finance_allocation_total')
            + (int) $globalEntries->where('type', FinanceEntry::TYPE_ALOKASI)->sum('nominal');

        $referral = (int) $projects->sum(
            fn (Project $project): int => (int) round((float) $project->referralCommissionAmount())
        );

        $expense = $outflow + $allocation;
        $profit = $contract - $expense - $referral;

        return [
            'contract' => $contract,
            'inflow' => $inflow,
            'project_inflow' => $projectInflow,
            'outflow' => $outflow,
            'allocation' => $allocation,
            'expense' => $expense,
            'referral' => $referral,
            'profit' => $profit,
            'outstanding' => max(0, $contract - $projectInflow),
            'paid_percent' => $contract > 0 ? min(100, (int) round(($projectInflow / $contract) * 100)) : 0,
            'profit_percent' => $contract > 0 ? round(($profit / $contract) * 100, 1) : 0.0,
            'projects_count' => $projects->count(),
        ];
    }

    /**
     * @return array<int, array{key: string, label: string, inflow: int, outflow: int, allocation: int, max: int}>
     */
    public function monthlySeries(int $months = 6): array
    {
        $start = today()->startOfMonth()->subMonths($months - 1);

        $entries = FinanceEntry::query()
            ->whereDate('entry_date', '>=', $start->toDateString())
            ->get(['type', 'nominal', 'entry_date']);

        $series = [];

        for ($index = 0; $index < $months; $index++) {
            $month = $start->copy()->addMonths($index);
            $monthEntries = $entries->filter(fn (FinanceEntry $entry): bool => $entry->entry_date?->format('Y-m') === $month->format('Y-m'));

            $series[] = [
                'key' => $month->format('Y-m'),
                'label' => $month->translatedFormat('M'),
                'inflow' => (int) $monthEntries->where('type', FinanceEntry::TYPE_MASUK)->sum('nominal'),
                'outflow' => (int) $monthEntries->where('type', FinanceEntry::TYPE_KELUAR)->sum('nominal'),
                'allocation' => (int) $monthEntries->where('type', FinanceEntry::TYPE_ALOKASI)->sum('nominal'),
                'max' => 0,
            ];
        }

        $max = collect($series)->max(fn (array $month): int => max($month['inflow'], $month['outflow'] + $month['allocation']));

        return collect($series)
            ->map(function (array $month) use ($max): array {
                $month['max'] = max(1, (int) $max);

                return $month;
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareEntryData(array $data, User $actor, ?Project $project = null): array
    {
        $project ??= isset($data['project_id']) && $data['project_id'] !== ''
            ? Project::query()->find($data['project_id'])
            : null;

        $type = (string) $data['type'];
        $percentage = isset($data['percentage']) && $data['percentage'] !== '' && $data['percentage'] !== null
            ? round((float) $data['percentage'], 2)
            : null;

        $nominal = max(0, (int) ($data['nominal'] ?? 0));

        if ($type === FinanceEntry::TYPE_ALOKASI && $percentage !== null && $project !== null) {
            $nominal = max(0, (int) round($project->nilai_kontrak * ($percentage / 100)));
        }

        return [
            'project_id' => $project?->id,
            'finance_category_id' => $data['finance_category_id'] ?? null,
            'type' => $type,
            'label' => trim((string) $data['label']),
            'nominal' => $nominal,
            'entry_date' => $data['entry_date'] ?? today()->toDateString(),
            'notes' => $data['notes'] ?? null,
            'user_id' => $type === FinanceEntry::TYPE_KELUAR ? ($data['user_id'] ?? null) : null,
            'percentage' => $type === FinanceEntry::TYPE_ALOKASI ? $percentage : null,
            // Alokasi tidak memindahkan uang, jadi tidak punya rekening.
            'account_id' => $type === FinanceEntry::TYPE_ALOKASI ? null : ($data['account_id'] ?? null),
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEntry(array $data, User $actor, ?Project $project = null): FinanceEntry
    {
        return FinanceEntry::create($this->prepareEntryData($data, $actor, $project) + $this->storeProof($data['proof'] ?? null));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEntry(FinanceEntry $entry, array $data, User $actor): FinanceEntry
    {
        $values = $this->prepareEntryData($data, $actor, $entry->project);
        unset($values['created_by']);
        $values['updated_by'] = $actor->id;
        $proof = $this->storeProof($data['proof'] ?? null);
        $oldProof = $entry->proof_path;

        $entry->update($values + $proof);

        if ($proof !== [] && $oldProof) {
            PrivateStorage::disk()->delete($oldProof);
        }

        return $entry;
    }

    /**
     * @return array{proof_path?: string, proof_name?: string}
     */
    public function storeProof(?UploadedFile $file): array
    {
        return $file === null ? [] : [
            'proof_path' => $file->store('finance-proofs', PrivateStorage::diskName()),
            'proof_name' => mb_substr($file->getClientOriginalName(), 0, 190),
        ];
    }

    /**
     * Catat pembayaran klien sebagai dana masuk. Tagihan dikunci selama proses
     * agar dua pembayaran bersamaan tidak melebihi sisa tagihan.
     *
     * @param  array{nominal: int, entry_date: string, account_id: int, notes?: string|null, proof?: UploadedFile|null}  $data
     */
    public function payInvoice(Invoice $invoice, array $data, User $actor): FinanceEntry
    {
        return DB::transaction(function () use ($invoice, $data, $actor): FinanceEntry {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if (! $locked->canReceivePayment()) {
                throw ValidationException::withMessages(['nominal' => 'Tagihan ini tidak sedang menunggu pembayaran.']);
            }

            if ($data['nominal'] > $locked->outstanding()) {
                throw ValidationException::withMessages([
                    'nominal' => 'Nominal melebihi sisa tagihan '.Rupiah::format($locked->outstanding()).'.',
                ]);
            }

            return FinanceEntry::create([
                'project_id' => $locked->project_id,
                'invoice_id' => $locked->id,
                'finance_category_id' => FinanceCategory::firstOrCreate(
                    ['name' => 'Pembayaran Klien'],
                    ['kind' => FinanceCategory::KIND_MASUK],
                )->id,
                'type' => FinanceEntry::TYPE_MASUK,
                'label' => mb_substr($locked->number.' — '.$locked->title, 0, 160),
                'nominal' => $data['nominal'],
                'entry_date' => $data['entry_date'],
                'account_id' => $data['account_id'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ] + $this->storeProof($data['proof'] ?? null));
        });
    }

    /**
     * @param  array{nominal: int, entry_date: string, account_id: int, notes?: string|null, proof?: UploadedFile|null}  $data
     */
    public function payBill(Bill $bill, array $data, User $actor): FinanceEntry
    {
        return DB::transaction(function () use ($bill, $data, $actor): FinanceEntry {
            $locked = Bill::query()->lockForUpdate()->findOrFail($bill->id);

            if ($data['nominal'] > $locked->outstanding()) {
                throw ValidationException::withMessages([
                    'nominal' => 'Nominal melebihi sisa yang harus dibayar '.Rupiah::format($locked->outstanding()).'.',
                ]);
            }

            return $this->paySource([
                'bill_id' => $locked->id,
                'project_id' => $locked->project_id,
                'finance_category_id' => $locked->finance_category_id,
                'label' => $locked->vendor_name.' — '.$locked->title,
            ], $data, $actor);
        });
    }

    /**
     * @param  array{entry_date: string, account_id: int, notes?: string|null, proof?: UploadedFile|null}  $data
     */
    public function payClaim(ExpenseClaim $claim, array $data, User $actor): FinanceEntry
    {
        return DB::transaction(function () use ($claim, $data, $actor): FinanceEntry {
            $locked = ExpenseClaim::query()->with('user:id,name')->lockForUpdate()->findOrFail($claim->id);

            if ($locked->status !== ExpenseClaim::STATUS_DISETUJUI) {
                throw ValidationException::withMessages(['account_id' => 'Hanya pengajuan yang disetujui yang bisa dibayar.']);
            }

            return $this->paySource([
                'expense_claim_id' => $locked->id,
                'project_id' => $locked->project_id,
                'finance_category_id' => $locked->finance_category_id,
                'label' => 'Ganti biaya '.$locked->user->name.' — '.$locked->title,
            ], ['nominal' => $locked->nominal] + $data, $actor);
        });
    }

    /**
     * Samakan transaksi komisi dengan nominal yang dinyatakan sudah dibayar.
     * Hanya selisihnya yang dicatat, misalnya setelah ada proyek baru.
     */
    public function recordCommission(Client $client, int $accountId, User $actor): void
    {
        DB::transaction(function () use ($client, $accountId, $actor): void {
            $locked = Client::query()->lockForUpdate()->findOrFail($client->id);
            $delta = (int) $locked->commission_paid_amount - (int) $locked->commissionEntries()->sum('nominal');

            if ($delta <= 0) {
                return;
            }

            $this->paySource([
                'commission_client_id' => $locked->id,
                'finance_category_id' => FinanceCategory::firstOrCreate(
                    ['name' => 'Komisi Referral'],
                    ['kind' => FinanceCategory::KIND_KELUAR],
                )->id,
                'label' => 'Komisi '.$locked->referral_code.' — '.$locked->name,
            ], [
                'nominal' => $delta,
                'entry_date' => $locked->commission_paid_date->toDateString(),
                'account_id' => $accountId,
            ], $actor);
        });
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  array<string, mixed>  $data
     */
    private function paySource(array $source, array $data, User $actor): FinanceEntry
    {
        return FinanceEntry::create(['label' => mb_substr($source['label'], 0, 160)] + $source + [
            'type' => FinanceEntry::TYPE_KELUAR,
            'nominal' => $data['nominal'],
            'entry_date' => $data['entry_date'],
            'account_id' => $data['account_id'],
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ] + $this->storeProof($data['proof'] ?? null));
    }

    /**
     * Daily/monthly helpers used by the dashboard cards.
     *
     * @return array{start: Carbon, end: Carbon}
     */
    public function currentMonthRange(): array
    {
        return [
            'start' => today()->startOfMonth(),
            'end' => today()->endOfMonth(),
        ];
    }
}
