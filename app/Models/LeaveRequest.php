<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    public const TYPE_CUTI = 'cuti';

    public const TYPES = [
        self::TYPE_CUTI => 'Cuti',
        'izin' => 'Izin',
        'sakit' => 'Sakit',
    ];

    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUSES = [
        self::STATUS_DIAJUKAN => 'Menunggu persetujuan',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    protected $fillable = ['user_id', 'type', 'start_date', 'end_date', 'days', 'reason', 'status', 'decided_by', 'decided_at', 'decision_note'];

    protected $attributes = ['status' => self::STATUS_DIAJUKAN];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'days' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DIAJUKAN);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DISETUJUI);
    }

    public function scopeBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query->whereDate('start_date', '<=', $to)->whereDate('end_date', '>=', $from);
    }

    /** Hari Senin sampai Jumat, termasuk tanggal awal dan akhir. */
    public static function workdays(CarbonInterface $from, CarbonInterface $to): int
    {
        return $from->gt($to) ? 0 : (int) $from->copy()->startOfDay()->diffInWeekdays($to->copy()->startOfDay()->addDay());
    }

    /** Jatah cuti yang belum terpakai; pengajuan yang masih menunggu ikut dihitung. */
    public static function remainingFor(int $userId, int $year): int
    {
        $used = (int) static::query()
            ->where('user_id', $userId)
            ->where('type', self::TYPE_CUTI)
            ->where('status', '!=', self::STATUS_DITOLAK)
            ->whereYear('start_date', $year)
            ->sum('days');

        return max(0, (int) Setting::read('leave_quota') - $used);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_DIAJUKAN;
    }

    public function getPeriodLabelAttribute(): string
    {
        return $this->start_date->isSameDay($this->end_date)
            ? $this->start_date->translatedFormat('d M Y')
            : $this->start_date->translatedFormat('d M').' – '.$this->end_date->translatedFormat('d M Y');
    }
}
