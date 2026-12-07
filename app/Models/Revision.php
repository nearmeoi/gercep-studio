<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Revision extends Model
{
    use HasFactory;

    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DIPROSES = 'diproses';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUSES = [
        self::STATUS_DIAJUKAN => 'Diajukan',
        self::STATUS_DIPROSES => 'Diproses',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    protected $fillable = [
        'project_id',
        'number',
        'title',
        'description',
        'phase',
        'task_id',
        'status',
        'submitted_at',
        'response_note',
        'responded_by',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Revision $revision) {
            if ($revision->submitted_at === null) {
                $revision->submitted_at = now();
            }

            if ($revision->number === null) {
                $revision->number = ((int) static::query()
                    ->where('project_id', $revision->project_id)
                    ->max('number')) + 1;
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getRelatedLabelAttribute(): ?string
    {
        if ($this->task) {
            return 'Tugas: '.$this->task->title.' ('.$this->task->phase_label.')';
        }

        if ($this->phase) {
            return 'Fase: '.(Project::PHASES[$this->phase] ?? $this->phase);
        }

        return null;
    }
}
