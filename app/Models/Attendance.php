<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    public const PLACES = [
        'kantor' => 'Di kantor',
        'remote' => 'Kerja remote',
    ];

    protected $fillable = ['user_id', 'work_date', 'checked_in_at', 'checked_out_at', 'place'];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Absen hari ini, atau absen semalam yang belum ditutup karena lembur. */
    public static function currentFor(User $user): ?self
    {
        return static::query()->where('user_id', $user->id)->whereDate('work_date', today())->first()
            ?? static::query()->where('user_id', $user->id)
                ->whereNull('checked_out_at')
                ->where('checked_in_at', '>=', now()->subHours(16))
                ->latest('checked_in_at')
                ->first();
    }

    public function isOpen(): bool
    {
        return $this->checked_out_at === null;
    }

    public function getDurationLabelAttribute(): ?string
    {
        if ($this->isOpen()) {
            return null;
        }

        $minutes = (int) $this->checked_in_at->diffInMinutes($this->checked_out_at);

        return intdiv($minutes, 60).' jam '.($minutes % 60).' menit';
    }
}
