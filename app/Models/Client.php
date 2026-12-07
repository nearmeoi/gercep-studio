<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Client extends Model
{
    use HasFactory;

    public const STATUS_BARU = 'baru';

    public const STATUS_DIHUBUNGI = 'dihubungi';

    public const STATUS_NEGOSIASI = 'negosiasi';

    public const STATUS_DEAL = 'deal';

    public const STATUS_GAGAL = 'gagal';

    public const STATUSES = [
        self::STATUS_BARU => 'Baru',
        self::STATUS_DIHUBUNGI => 'Dihubungi',
        self::STATUS_NEGOSIASI => 'Negosiasi',
        self::STATUS_DEAL => 'Deal',
        self::STATUS_GAGAL => 'Gagal',
    ];

    public const SOURCE_DIRECT = 'direct';

    public const SOURCE_REFERRAL = 'referral';

    public const SOURCES = [
        self::SOURCE_DIRECT => 'Direct',
        self::SOURCE_REFERRAL => 'Referral',
    ];

    public const COMMISSION_BELUM = 'belum_dibayar';

    public const COMMISSION_SUDAH = 'sudah_dibayar';

    public const COMMISSION_STATUSES = [
        self::COMMISSION_BELUM => 'Belum Dibayar',
        self::COMMISSION_SUDAH => 'Sudah Dibayar',
    ];

    /** Statuses that are no longer considered an open sales lead. */
    public const CLOSED_STATUSES = [self::STATUS_DEAL, self::STATUS_GAGAL];

    protected $fillable = [
        'name',
        'company',
        'whatsapp',
        'email',
        'needs_notes',
        'source',
        'status',
        'referred_by',
        'commission_eligible_to',
        'commission_rate',
        'commission_status',
        'project_value',
        'next_follow_up_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'commission_rate' => 'decimal:2',
            'project_value' => 'decimal:2',
            'next_follow_up_date' => 'date',
        ];
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class)->orderByDesc('follow_up_date')->orderByDesc('id');
    }

    public function latestFollowUp(): HasOne
    {
        return $this->hasOne(FollowUp::class)->latestOfMany();
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class)->latest('start_date')->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('company', 'like', "%{$term}%")
                ->orWhere('whatsapp', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('needs_notes', 'like', "%{$term}%");
        });
    }

    public function scopeOverdueFollowUp(Builder $query): Builder
    {
        return $query->whereNotNull('next_follow_up_date')
            ->whereDate('next_follow_up_date', '<', today())
            ->whereNotIn('status', self::CLOSED_STATUSES);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', self::CLOSED_STATUSES);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getSourceLabelAttribute(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    public function getCommissionStatusLabelAttribute(): ?string
    {
        return $this->commission_status
            ? (self::COMMISSION_STATUSES[$this->commission_status] ?? $this->commission_status)
            : null;
    }

    public function isReferral(): bool
    {
        return $this->source === self::SOURCE_REFERRAL;
    }

    public function isOverdue(): bool
    {
        return $this->next_follow_up_date !== null
            && $this->next_follow_up_date->lt(today())
            && ! in_array($this->status, self::CLOSED_STATUSES, true);
    }

    public function commissionAmount(): ?float
    {
        if (! $this->isReferral() || $this->project_value === null || $this->commission_rate === null) {
            return null;
        }

        return round((float) $this->project_value * ((float) $this->commission_rate / 100), 2);
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return strtoupper(collect($words)->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('')) ?: '?';
    }

    public function avatarClasses(): string
    {
        $palettes = [
            'bg-[#E9F2FF] text-[#0C66E4]',
            'bg-[#F3F0FF] text-[#5E4DB2]',
            'bg-[#DCFFF1] text-[#216E4E]',
            'bg-[#FFF7D6] text-[#7F5F01]',
            'bg-[#FFEDEB] text-[#AE2E24]',
            'bg-[#E6FCFF] text-[#206A83]',
        ];

        return $palettes[($this->id ?: crc32($this->name)) % count($palettes)];
    }
}
