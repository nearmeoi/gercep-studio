<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PayrollRun extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_DIBAYAR = 'dibayar';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_DIBAYAR => 'Sudah dibayar',
    ];

    protected $fillable = ['period', 'status', 'paid_date', 'account_id', 'created_by'];

    protected $attributes = ['status' => self::STATUS_DRAFT];

    protected function casts(): array
    {
        return ['paid_date' => 'date'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'account_id');
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function month(): Carbon
    {
        return Carbon::createFromFormat('!Y-m', $this->period);
    }

    public function getPeriodLabelAttribute(): string
    {
        return $this->month()->translatedFormat('F Y');
    }
}
