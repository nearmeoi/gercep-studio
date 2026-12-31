<?php

namespace App\Models;

use App\Support\PrivateStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Penggantian biaya yang lebih dulu dibayar anggota tim. */
class ExpenseClaim extends Model
{
    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_DIBAYAR = 'dibayar';

    public const STATUSES = [
        self::STATUS_DIAJUKAN => 'Menunggu persetujuan',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_DIBAYAR => 'Sudah diganti',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    protected $fillable = [
        'user_id',
        'project_id',
        'finance_category_id',
        'title',
        'nominal',
        'expense_date',
        'notes',
        'proof_path',
        'proof_name',
        'status',
        'decided_by',
        'decided_at',
        'decision_note',
    ];

    protected $attributes = ['status' => self::STATUS_DIAJUKAN];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'expense_date' => 'date',
            'decided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (ExpenseClaim $claim): void {
            if ($claim->proof_path) {
                PrivateStorage::disk()->delete($claim->proof_path);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FinanceEntry::class);
    }

    /** Pengajuan yang boleh diputuskan orang ini: bukan miliknya, kecuali admin. */
    public function scopeDecidableBy(Builder $query, User $user): Builder
    {
        return $query->where('status', self::STATUS_DIAJUKAN)->notOwnedUnlessAdmin($user);
    }

    /** Tidak ada yang memutuskan pengajuannya sendiri, kecuali admin. */
    public function scopeNotOwnedUnlessAdmin(Builder $query, User $user): Builder
    {
        return $query->when(! $user->isAdmin(), fn (Builder $query) => $query->where('user_id', '!=', $user->id));
    }

    public function canBeDecidedBy(User $user): bool
    {
        return in_array($this->status, [self::STATUS_DIAJUKAN, self::STATUS_DISETUJUI], true)
            && ($user->isAdmin() || $this->user_id !== $user->id);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_DIAJUKAN;
    }

    public function syncPayments(): void
    {
        if (in_array($this->status, [self::STATUS_DISETUJUI, self::STATUS_DIBAYAR], true)) {
            $this->update(['status' => $this->payments()->exists() ? self::STATUS_DIBAYAR : self::STATUS_DISETUJUI]);
        }
    }
}
