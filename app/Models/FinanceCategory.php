<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceCategory extends Model
{
    public const KIND_MASUK = 'masuk';

    public const KIND_KELUAR = 'keluar';

    public const KIND_ALOKASI = 'alokasi';

    public const KIND_SEMUA = 'semua';

    public const KINDS = [
        self::KIND_MASUK => 'Pemasukan',
        self::KIND_KELUAR => 'Pengeluaran',
        self::KIND_ALOKASI => 'Alokasi / cadangan',
        self::KIND_SEMUA => 'Semua jenis',
    ];

    protected $fillable = [
        'name',
        'kind',
        'exclude_from_profit',
    ];

    protected function casts(): array
    {
        return ['exclude_from_profit' => 'boolean'];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(FinanceEntry::class);
    }

    public function scopeForExpense(Builder $query): Builder
    {
        return $query->whereIn('kind', [self::KIND_KELUAR, self::KIND_SEMUA]);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    public function getKindLabelAttribute(): string
    {
        return self::KINDS[$this->kind] ?? self::KINDS[self::KIND_SEMUA];
    }
}
