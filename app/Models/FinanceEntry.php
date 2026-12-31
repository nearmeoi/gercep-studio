<?php

namespace App\Models;

use App\Support\PrivateStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceEntry extends Model
{
    public const TYPE_MASUK = 'masuk';

    public const TYPE_KELUAR = 'keluar';

    public const TYPE_ALOKASI = 'alokasi';

    public const TYPES = [
        self::TYPE_MASUK => 'Dana masuk',
        self::TYPE_KELUAR => 'Pengeluaran',
        self::TYPE_ALOKASI => 'Alokasi / cadangan',
    ];

    public const TYPE_SHORT = [
        self::TYPE_MASUK => 'Masuk',
        self::TYPE_KELUAR => 'Keluar',
        self::TYPE_ALOKASI => 'Alokasi',
    ];

    protected $fillable = [
        'project_id',
        'finance_category_id',
        'type',
        'label',
        'nominal',
        'entry_date',
        'notes',
        'user_id',
        'percentage',
        'account_id',
        'invoice_id',
        'bill_id',
        'expense_claim_id',
        'payroll_item_id',
        'commission_client_id',
        'proof_path',
        'proof_name',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'entry_date' => 'date',
            'percentage' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        $sync = function (FinanceEntry $entry): void {
            $ids = array_unique(array_filter([$entry->invoice_id, $entry->getOriginal('invoice_id')]));
            Invoice::query()->whereKey($ids)->get()->each->syncPaidAmount();
            $entry->bill?->syncPayments();
            $entry->claim?->syncPayments();
        };

        static::saved($sync);
        static::deleted($sync);
        static::deleted(function (FinanceEntry $entry): void {
            if ($entry->proof_path) {
                PrivateStorage::disk()->delete($entry->proof_path);
            }
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'account_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(ExpenseClaim::class, 'expense_claim_id');
    }

    public function payrollItem(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class);
    }

    /** Gaji dan komisi dibatalkan dari halamannya, bukan dihapus satu per satu. */
    public function isLockedToSource(): bool
    {
        return $this->payroll_item_id !== null || $this->commission_client_id !== null;
    }

    /** Uang yang benar-benar bergerak, tetapi belum dipasangkan ke rekening. */
    public function scopeWithoutAccount(Builder $query): Builder
    {
        return $query->whereNull('account_id')->whereIn('type', [self::TYPE_MASUK, self::TYPE_KELUAR]);
    }

    /**
     * Transaksi yang lahir dari dokumen lain diubah lewat dokumennya, supaya
     * angka di kedua tempat tidak pernah berbeda.
     *
     * @return array{label: string, url: string}|null
     */
    public function source(): ?array
    {
        return match (true) {
            $this->invoice_id !== null => ['label' => 'Tagihan', 'url' => route('finance.invoices.show', $this->invoice_id)],
            $this->bill_id !== null => ['label' => 'Tagihan vendor', 'url' => route('finance.bills.show', $this->bill_id)],
            $this->expense_claim_id !== null => ['label' => 'Pengajuan biaya', 'url' => route('finance.claims.index', ['status' => ExpenseClaim::STATUS_DIBAYAR])],
            $this->payroll_item_id !== null => ['label' => 'Penggajian', 'url' => route('finance.payroll.show', $this->payrollItem->payroll_run_id)],
            $this->commission_client_id !== null => ['label' => 'Komisi referral', 'url' => route('referrals.index')],
            default => null,
        };
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, 'finance_category_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeForProject(Builder $query, ?int $projectId): Builder
    {
        return $projectId === null
            ? $query->whereNull('project_id')
            : $query->where('project_id', $projectId);
    }

    /** Nomor kwitansi mengikuti transaksinya, jadi tidak berubah walau dicetak ulang. */
    public function receiptNumber(): string
    {
        return 'KWT-'.$this->entry_date->format('Y').'-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getTypeShortAttribute(): string
    {
        return self::TYPE_SHORT[$this->type] ?? $this->type;
    }

    public function getCategoryNameAttribute(): string
    {
        return $this->category?->name ?? 'Tanpa kategori';
    }

    public function isIncome(): bool
    {
        return $this->type === self::TYPE_MASUK;
    }

    public function isExpense(): bool
    {
        return $this->type === self::TYPE_KELUAR;
    }

    public function isAllocation(): bool
    {
        return $this->type === self::TYPE_ALOKASI;
    }

    public function isSalary(): bool
    {
        return $this->user_id !== null;
    }

    /**
     * Salary entries of other members stay visible as rows, but their nominal
     * is masked for non-finance viewers. Totals always include every entry.
     */
    public function nominalVisibleTo(User $viewer): bool
    {
        return ! $this->isSalary() || $viewer->isFinanceTeam() || $this->user_id === $viewer->id;
    }
}
