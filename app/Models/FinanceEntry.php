<?php

namespace App\Models;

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
