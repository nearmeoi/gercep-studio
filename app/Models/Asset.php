<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    public const CONDITIONS = [
        'baik' => 'Baik',
        'perlu_servis' => 'Perlu servis',
        'rusak' => 'Rusak',
        'dilepas' => 'Tidak dipakai lagi',
    ];

    protected $fillable = ['name', 'category', 'serial_number', 'condition', 'holder_id', 'purchase_date', 'purchase_price', 'notes'];

    protected $attributes = ['condition' => 'baik'];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'purchase_price' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Asset $asset): void {
            $last = (int) static::query()->pluck('code')->map(fn (string $code): int => (int) substr($code, 5))->max();
            $asset->code ??= sprintf('INVT-%03d', $last + 1);
        });
    }

    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'holder_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AssetLog::class);
    }

    /** Simpan jejak pemegang dan kondisi saat ini. */
    public function record(?string $note, User $actor): AssetLog
    {
        return $this->logs()->create([
            'holder_id' => $this->holder_id,
            'condition' => $this->condition,
            'note' => $note,
            'created_by' => $actor->id,
        ]);
    }
}
