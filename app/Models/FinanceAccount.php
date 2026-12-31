<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceAccount extends Model
{
    public const KINDS = [
        'bank' => 'Rekening bank',
        'kas' => 'Kas tunai',
        'ewallet' => 'Dompet digital',
    ];

    public const KIND_ICONS = [
        'bank' => 'landmark',
        'kas' => 'banknote',
        'ewallet' => 'phone',
    ];

    protected $fillable = [
        'name',
        'kind',
        'bank_name',
        'account_number',
        'account_holder',
        'opening_balance',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(FinanceEntry::class, 'account_id');
    }

    public function transfersOut(): HasMany
    {
        return $this->hasMany(FinanceTransfer::class, 'from_account_id');
    }

    public function transfersIn(): HasMany
    {
        return $this->hasMany(FinanceTransfer::class, 'to_account_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'account_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Muat komponen saldo. Alokasi hanya menandai dana, uangnya tidak keluar
     * dari rekening, sehingga tidak ikut dihitung. $until: sampai tanggal ini.
     */
    public function scopeWithBalance(Builder $query, ?string $until = null): Builder
    {
        $entries = fn (string $type) => fn (Builder $entry) => $entry
            ->where('type', $type)
            ->when($until, fn (Builder $entry) => $entry->whereDate('entry_date', '<=', $until));
        $transfers = fn (Builder $transfer) => $transfer
            ->when($until, fn (Builder $transfer) => $transfer->whereDate('transfer_date', '<=', $until));

        return $query
            ->withSum(['entries as balance_in' => $entries(FinanceEntry::TYPE_MASUK)], 'nominal')
            ->withSum(['entries as balance_out' => $entries(FinanceEntry::TYPE_KELUAR)], 'nominal')
            ->withSum(['transfersIn as balance_transfer_in' => $transfers], 'nominal')
            ->withSum(['transfersOut as balance_transfer_out' => $transfers], 'nominal');
    }

    /** Saldo saat ini; hanya berlaku bila dimuat lewat withBalance(). */
    public function getBalanceAttribute(): int
    {
        return $this->opening_balance
            + (int) $this->balance_in - (int) $this->balance_out
            + (int) $this->balance_transfer_in - (int) $this->balance_transfer_out;
    }

    public function getKindLabelAttribute(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    public function getIconAttribute(): string
    {
        return self::KIND_ICONS[$this->kind] ?? 'wallet';
    }

    public function getDetailAttribute(): string
    {
        return collect([$this->bank_name, $this->account_number, $this->account_holder ? 'a.n. '.$this->account_holder : null])
            ->filter()
            ->implode(' · ') ?: $this->kind_label;
    }

    public function isUsed(): bool
    {
        return $this->entries()->exists()
            || $this->transfersIn()->exists()
            || $this->transfersOut()->exists()
            || $this->invoices()->exists();
    }
}
