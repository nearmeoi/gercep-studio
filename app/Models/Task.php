<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Task extends Model
{
    use HasFactory;

    public const STATUS_BELUM = 'belum';

    public const STATUS_BERJALAN = 'berjalan';

    public const STATUS_DITINJAU = 'ditinjau';

    public const STATUS_DONE = 'done';

    public const STATUS_TERHAMBAT = 'terhambat';

    public const STATUSES = [
        self::STATUS_BELUM => 'Belum',
        self::STATUS_BERJALAN => 'Berjalan',
        self::STATUS_DITINJAU => 'Ditinjau',
        self::STATUS_DONE => 'Done',
        self::STATUS_TERHAMBAT => 'Terhambat',
    ];

    protected $fillable = [
        'project_id',
        'title',
        'phase',
        'assignee_id',
        'status',
        'due_date',
        'sort_order',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Task $task) {
            if ($task->status === self::STATUS_DONE) {
                if (! $task->completed_at) {
                    $task->completed_at = now();
                }
            } else {
                $task->completed_at = null;
            }
        });

        static::saved(fn (Task $task) => $task->project?->syncProgress());
        static::deleted(fn (Task $task) => $task->project?->syncProgress());
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('project', fn (Builder $project) => $project->visibleTo($user));
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_DONE);
    }

    public function scopeDoneBetween(Builder $query, Carbon $start, Carbon $end): Builder
    {
        return $query->where('status', self::STATUS_DONE)
            ->whereBetween('completed_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]);
    }

    public function scopeDueBetween(Builder $query, Carbon $start, Carbon $end): Builder
    {
        return $query->whereBetween('due_date', [$start->toDateString(), $end->toDateString()]);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getPhaseLabelAttribute(): string
    {
        return Project::PHASES[$this->phase] ?? $this->phase;
    }

    public function isOverdue(): bool
    {
        return $this->status !== self::STATUS_DONE
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }

    public function isDueThisWeek(): bool
    {
        return $this->due_date !== null
            && $this->due_date->betweenIncluded(today()->startOfWeek(), today()->endOfWeek());
    }
}
