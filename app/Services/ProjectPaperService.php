<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\ExpenseClaim;
use App\Models\FinanceEntry;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\Quote;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Semua surat satu proyek dalam satu daftar: yang dibuat sistem dan yang
 * diunggah. Tidak ada yang disalin, jadi isinya selalu sama dengan aslinya.
 */
class ProjectPaperService
{
    public const KINDS = [
        'spk' => 'SPK',
        'penawaran' => 'Penawaran',
        'kontrak' => 'Kontrak',
        'invoice' => 'Invoice',
        'kwitansi' => 'Kwitansi',
        'bukti' => 'Bukti & nota',
        'lain' => 'Lainnya',
    ];

    /** Kategori unggahan ke kelompok di daftar. */
    private const UPLOAD_KINDS = [
        'perjanjian_kerja' => 'kontrak',
        'perjanjian_kerja_tim' => 'kontrak',
        'invoice' => 'invoice',
        'kuitansi' => 'kwitansi',
    ];

    /**
     * Surat bernominal hanya untuk yang memang boleh membuka halaman aslinya.
     *
     * @return Collection<int, array{kind: string, title: string, meta: string, date: Carbon, url: string, file: bool, upload: ProjectDocument|null}>
     */
    public function for(Project $project, User $user): Collection
    {
        return collect()
            ->concat($user->can('view', $project) ? $this->uploads($project) : [])
            ->concat($user->hasModule('sales') ? $this->quotes($project) : [])
            ->concat($this->workOrders($project, $user))
            ->concat($user->hasModule('contracts') ? $this->contracts($project) : [])
            ->concat($user->isFinanceTeam() ? $this->finance($project) : [])
            ->sortByDesc(fn (array $paper): int => $paper['date']->getTimestamp())
            ->values();
    }

    private function uploads(Project $project): Collection
    {
        return $project->documents()->with('uploader:id,name')->get()->map(fn (ProjectDocument $document): array => $this->paper(
            self::UPLOAD_KINDS[$document->category] ?? 'lain',
            $document->title,
            [$document->category_label, $document->size_label, 'diunggah '.($document->uploader?->name ?? 'Sistem')],
            $document->created_at,
            route('projects.archive.download', [$project, $document]),
            file: true,
            upload: $document,
        ));
    }

    private function quotes(Project $project): Collection
    {
        return Quote::query()->where('project_id', $project->id)->where('total', '>', 0)->get()->map(fn (Quote $quote): array => $this->paper(
            'penawaran', $quote->number, [$quote->title, Rupiah::format($quote->total)], $quote->issue_date, route('quotes.print', $quote),
        ));
    }

    /** Anggota hanya melihat SPK miliknya karena ada nominal bayaran. */
    private function workOrders(Project $project, User $user): Collection
    {
        return $project->workOrders()->with('user:id,name')
            ->when(! $user->isFinanceTeam(), fn ($query) => $query->where('user_id', $user->id))
            ->get()
            ->map(fn (WorkOrder $order): array => $this->paper(
                'spk', $order->number, ['Untuk '.($order->user?->name ?? 'anggota tim'), $order->role, $order->amount ? Rupiah::format($order->amount) : null], $order->issue_date, route('projects.work-orders.show', $order),
            ));
    }

    private function contracts(Project $project): Collection
    {
        return Contract::query()->where('project_id', $project->id)->get()->map(fn (Contract $contract): array => $this->paper(
            'kontrak',
            $contract->number,
            [$contract->title, $contract->party_name, match (true) {
                $contract->isSigned() => 'sudah ditandatangani',
                $contract->isClient() => 'perlu ditandatangani',
                default => null,
            }],
            $contract->start_date,
            // Yang belum ditandatangani dibuka di halamannya: di sana ada tombol cetak dan unggah.
            $contract->isSigned() ? route('contracts.file', $contract) : route('contracts.show', $contract),
            file: $contract->isSigned(),
        ));
    }

    private function finance(Project $project): Collection
    {
        $invoices = $project->invoices()->notCancelled()->get()->map(fn (Invoice $invoice): array => $this->paper(
            'invoice',
            $invoice->number,
            [$invoice->title, Rupiah::format($invoice->total), Invoice::DISPLAY_STATUSES[$invoice->display_status]],
            $invoice->issue_date,
            route('finance.invoices.print', $invoice),
        ));

        $entries = $project->financeEntries()->get();

        $receipts = $entries->filter->isIncome()->map(fn (FinanceEntry $entry): array => $this->paper(
            'kwitansi', $entry->receiptNumber(), [$entry->label, Rupiah::format($entry->nominal)], $entry->entry_date, route('finance.transactions.receipt', $entry),
        ));

        $proofs = $entries->whereNotNull('proof_path')->map(fn (FinanceEntry $entry): array => $this->paper(
            'bukti',
            $entry->label,
            [$entry->isIncome() ? 'Bukti transfer masuk' : 'Bukti pengeluaran', Rupiah::format($entry->nominal)],
            $entry->entry_date,
            route('finance.transactions.proof', $entry),
            file: true,
        ));

        $claims = ExpenseClaim::query()
            ->where('project_id', $project->id)
            ->where('status', '!=', ExpenseClaim::STATUS_DITOLAK)
            ->whereNotNull('proof_path')
            ->with('user:id,name')
            ->get()
            ->map(fn (ExpenseClaim $claim): array => $this->paper(
                'bukti', $claim->title, ['Nota '.($claim->user?->name ?? 'anggota'), Rupiah::format($claim->nominal)], $claim->expense_date, route('claims.proof', $claim), file: true,
            ));

        return collect()->concat($invoices)->concat($receipts)->concat($proofs)->concat($claims);
    }

    /**
     * @param  list<string|null>  $meta
     * @return array{kind: string, title: string, meta: string, date: Carbon, url: string, file: bool, upload: ProjectDocument|null}
     */
    private function paper(string $kind, string $title, array $meta, Carbon $date, string $url, bool $file = false, ?ProjectDocument $upload = null): array
    {
        return ['kind' => $kind, 'title' => $title, 'meta' => implode(' · ', array_filter($meta)), 'date' => $date, 'url' => $url, 'file' => $file, 'upload' => $upload];
    }
}
