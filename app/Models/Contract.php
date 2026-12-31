<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Support\PrivateStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    use HasDocumentNumber;

    public const NUMBER_PREFIX = 'KTR';

    /** Berapa hari sebelum berakhir kontrak mulai diingatkan. */
    public const NOTICE_DAYS = 30;

    public const PARTY_TYPES = [
        'klien' => 'Klien',
        'vendor' => 'Vendor',
        'karyawan' => 'Karyawan',
    ];

    public const DISPLAY_STATUSES = [
        'aktif' => 'Aktif',
        'segera' => 'Segera berakhir',
        'berakhir' => 'Sudah berakhir',
    ];

    protected $fillable = ['project_id', 'title', 'party_type', 'party_name', 'start_date', 'end_date', 'value', 'file_path', 'file_name', 'notes', 'created_by'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'value' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (Contract $contract): void {
            if ($contract->file_path) {
                PrivateStorage::disk()->delete($contract->file_path);
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function scopeDisplayStatus(Builder $query, string $status): Builder
    {
        $notice = today()->addDays(self::NOTICE_DAYS);

        return match ($status) {
            'segera' => $query->whereDate('end_date', '>=', today())->whereDate('end_date', '<=', $notice),
            'berakhir' => $query->whereDate('end_date', '<', today()),
            default => $query->where(fn (Builder $query) => $query->whereNull('end_date')->orWhereDate('end_date', '>', $notice)),
        };
    }

    public function getDisplayStatusAttribute(): string
    {
        return match (true) {
            $this->end_date === null => 'aktif',
            $this->end_date->lt(today()) => 'berakhir',
            $this->end_date->lte(today()->addDays(self::NOTICE_DAYS)) => 'segera',
            default => 'aktif',
        };
    }
}
