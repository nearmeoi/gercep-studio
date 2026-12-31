<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tagihan dari vendor yang harus dibayar perusahaan (utang). */
class Bill extends Model
{
    /** Tagihan berulang muncul sekian hari sebelum jatuh tempo. */
    public const LEAD_DAYS = 7;

    public const DISPLAY_STATUSES = [
        'belum' => 'Belum dibayar',
        'segera' => 'Segera jatuh tempo',
        'terlambat' => 'Lewat jatuh tempo',
        'lunas' => 'Lunas',
    ];

    protected $fillable = [
        'vendor_name',
        'title',
        'project_id',
        'finance_category_id',
        'recurring_expense_id',
        'nominal',
        'due_date',
        'notes',
        'created_by',
    ];

    protected $attributes = ['paid_amount' => 0];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'paid_amount' => 'integer',
            'due_date' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, 'finance_category_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FinanceEntry::class)->orderBy('entry_date')->orderBy('id');
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereColumn('paid_amount', '<', 'nominal');
    }

    /** Belum lunas dan jatuh tempo dalam tiga hari, termasuk yang sudah lewat. */
    public function scopeDueSoon(Builder $query): Builder
    {
        return $query->unpaid()->whereDate('due_date', '<=', today()->addDays(3));
    }

    public function outstanding(): int
    {
        return max(0, $this->nominal - $this->paid_amount);
    }

    public function getDisplayStatusAttribute(): string
    {
        return match (true) {
            $this->outstanding() === 0 => 'lunas',
            $this->due_date->lt(today()) => 'terlambat',
            $this->due_date->lte(today()->addDays(3)) => 'segera',
            default => 'belum',
        };
    }

    public function syncPayments(): void
    {
        $this->forceFill(['paid_amount' => (int) $this->payments()->sum('nominal')])->saveQuietly();
    }
}
