<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pindah dana antar rekening sendiri: bukan pemasukan dan bukan pengeluaran. */
class FinanceTransfer extends Model
{
    protected $fillable = [
        'from_account_id',
        'to_account_id',
        'nominal',
        'transfer_date',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'transfer_date' => 'date',
        ];
    }

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'from_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'to_account_id');
    }
}
