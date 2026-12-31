<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Milestone extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'title',
        'due_date',
        'is_completed',
        'sort_order',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
            'approved_at' => 'datetime',
            'amount' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Milestone $milestone) {
            if ($milestone->is_completed) {
                $milestone->completed_at ??= now();
            } else {
                $milestone->completed_at = null;
                // Persetujuan klien berlaku untuk hasil yang sudah selesai.
                $milestone->approved_at = null;
                $milestone->approved_by_name = null;
            }
        });

        static::saved(fn (Milestone $milestone) => $milestone->project?->touch());
        static::deleted(fn (Milestone $milestone) => $milestone->project?->touch());
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Tagihan yang masih berlaku untuk tahap ini. */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->notCancelled()->latest('id');
    }

    /** Klien sudah setuju, tetapi tagihannya belum dibuat. */
    public function scopeReadyToInvoice(Builder $query): Builder
    {
        return $query->whereNotNull('approved_at')
            ->where('amount', '>', 0)
            ->whereDoesntHave('invoices', fn (Builder $invoice) => $invoice->notCancelled());
    }

    public function approve(string $name): void
    {
        $this->forceFill(['approved_at' => now(), 'approved_by_name' => $name])->save();
    }

    public function isOverdue(): bool
    {
        return ! $this->is_completed
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }
}
