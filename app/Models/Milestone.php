<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Milestone extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'title',
        'due_date',
        'is_completed',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Milestone $milestone) {
            if ($milestone->is_completed) {
                $milestone->completed_at ??= now();
            } else {
                $milestone->completed_at = null;
            }
        });

        static::saved(fn (Milestone $milestone) => $milestone->project?->touch());
        static::deleted(fn (Milestone $milestone) => $milestone->project?->touch());
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function isOverdue(): bool
    {
        return ! $this->is_completed
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }
}
