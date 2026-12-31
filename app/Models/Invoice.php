<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasLineItems;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasDocumentNumber, HasLineItems;

    public const NUMBER_PREFIX = 'INV';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_TERKIRIM = 'terkirim';

    public const STATUS_BATAL = 'batal';

    /** Status yang tampil; sebagian/lunas/terlambat diturunkan dari pembayaran. */
    public const DISPLAY_STATUSES = [
        'draft' => 'Draf',
        'terkirim' => 'Menunggu dibayar',
        'terlambat' => 'Lewat jatuh tempo',
        'sebagian' => 'Dibayar sebagian',
        'lunas' => 'Lunas',
        'batal' => 'Dibatalkan',
    ];

    protected $fillable = [
        'client_id',
        'project_id',
        'milestone_id',
        'account_id',
        'title',
        'issue_date',
        'due_date',
        'status',
        'items',
        'notes',
        'created_by',
    ];

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'paid_amount' => 0,
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'items' => 'array',
            'total' => 'integer',
            'paid_amount' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'account_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FinanceEntry::class)->orderBy('entry_date')->orderBy('id');
    }

    public function scopeNotCancelled(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_BATAL);
    }

    /** Sudah dikirim dan belum lunas: inilah piutang. */
    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_TERKIRIM)->whereColumn('paid_amount', '<', 'total');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->unpaid()->whereDate('due_date', '<', today());
    }

    public function scopeDisplayStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'draft', 'batal' => $query->where('status', $status),
            'lunas' => $query->where('status', self::STATUS_TERKIRIM)->whereColumn('paid_amount', '>=', 'total'),
            'terlambat' => $query->overdue(),
            'sebagian' => $query->unpaid()->whereDate('due_date', '>=', today())->where('paid_amount', '>', 0),
            'terkirim' => $query->unpaid()->whereDate('due_date', '>=', today())->where('paid_amount', 0),
            default => $query,
        };
    }

    public function getDisplayStatusAttribute(): string
    {
        return match (true) {
            $this->status !== self::STATUS_TERKIRIM => $this->status,
            $this->outstanding() === 0 => 'lunas',
            $this->due_date->lt(today()) => 'terlambat',
            $this->paid_amount > 0 => 'sebagian',
            default => 'terkirim',
        };
    }

    public function outstanding(): int
    {
        return max(0, $this->total - $this->paid_amount);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function canReceivePayment(): bool
    {
        return $this->status === self::STATUS_TERKIRIM && $this->outstanding() > 0;
    }

    public function syncPaidAmount(): void
    {
        $this->forceFill(['paid_amount' => (int) $this->payments()->sum('nominal')])->saveQuietly();
    }
}
