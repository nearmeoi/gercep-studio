<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItem extends Model
{
    protected $fillable = ['payroll_run_id', 'user_id', 'base_salary', 'allowance', 'bonus', 'deduction', 'notes'];

    protected $attributes = ['bonus' => 0, 'deduction' => 0];

    protected function casts(): array
    {
        return [
            'base_salary' => 'integer',
            'allowance' => 'integer',
            'bonus' => 'integer',
            'deduction' => 'integer',
            'net' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PayrollItem $item): void {
            $item->net = max(0, $item->base_salary + $item->allowance + $item->bonus - $item->deduction);
        });
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Slip baru terbit setelah gajinya dibayar. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereHas('run', fn (Builder $run) => $run->where('status', PayrollRun::STATUS_DIBAYAR));
    }
}
