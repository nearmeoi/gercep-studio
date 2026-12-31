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
        'prospective_project_name',
        'prospective_project_description',
        'source',
        'status',
        'relation_id',
        'referral_code',
        'referred_by',
        'commission_eligible_to',
        'commission_rate',
        'commission_status',
        'commission_paid_date',
        'commission_paid_amount',
        'commission_proof_path',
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
            'commission_paid_date' => 'date',
            'commission_paid_amount' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Client $client): void {
            if ($client->source === self::SOURCE_REFERRAL && empty($client->referral_code)) {
                $client->referral_code = static::generateReferralCode();
            }

            if ($client->isDirty(['commission_status', 'source'])) {
                $client->syncCommissionPaidAmount();
            }
        });
    }

    public static function generateReferralCode(?string $year = null): string
    {
        $prefix = 'REF-'.($year ?? now()->format('Y')).'-';

        $latest = static::query()
            ->whereLike('referral_code', $prefix.'%')
            ->orderByDesc('id')
            ->value('referral_code');

        $nextNumber = 1;

        if ($latest && preg_match('/REF-\d{4}-(\d+)/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $code = sprintf('%s%03d', $prefix, $nextNumber++);
        } while (static::query()->where('referral_code', $code)->exists());

        return $code;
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

    /** Transaksi pembayaran komisi referral klien ini. */
    public function commissionEntries(): HasMany
    {
        return $this->hasMany(FinanceEntry::class, 'commission_client_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class)->latest('issue_date')->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('issue_date')->latest('id');
    }

    public function convertedProject(): HasOne
    {
        return $this->hasOne(Project::class)->where('is_conversion', true);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function relation(): BelongsTo
    {
        return $this->belongsTo(Relation::class);
    }

    public function scopeReferral(Builder $query): Builder
    {
        return $query->where('source', self::SOURCE_REFERRAL);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->whereLike('name', "%{$term}%")
                ->orWhereLike('company', "%{$term}%")
                ->orWhereLike('whatsapp', "%{$term}%")
                ->orWhereLike('email', "%{$term}%")
                ->orWhereLike('needs_notes', "%{$term}%")
                ->orWhereLike('prospective_project_name', "%{$term}%");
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

    public function normalizedWhatsApp(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '620')) {
            return '62'.substr($digits, 3);
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }

    public function whatsappUrl(): ?string
    {
        $number = $this->normalizedWhatsApp();

        return $number ? 'https://wa.me/'.$number : null;
    }

    /** Total nilai kontrak seluruh proyek klien, termasuk yang diarsipkan. */
    public function contractTotal(): int
    {
        if (! $this->exists) {
            return 0;
        }

        // Diisi oleh withSum('projects', 'nilai_kontrak') pada halaman daftar.
        if (array_key_exists('projects_sum_nilai_kontrak', $this->attributes)) {
            return (int) $this->attributes['projects_sum_nilai_kontrak'];
        }

        return (int) $this->projects()->sum('nilai_kontrak');
    }

    /**
     * Dasar komisi: jumlah nilai kontrak proyek. Selama belum ada proyek
     * bernilai kontrak, perkiraan nilai proyek pada data klien yang dipakai.
     */
    public function commissionBase(): ?float
    {
        $contracts = $this->contractTotal();

        if ($contracts > 0) {
            return (float) $contracts;
        }

        return $this->project_value === null ? null : (float) $this->project_value;
    }

    public function commissionAmount(): ?float
    {
        if (! $this->isReferral() || $this->commission_rate === null) {
            return null;
        }

        $base = $this->commissionBase();

        return $base === null ? null : round($base * ((float) $this->commission_rate / 100), 2);
    }

    /** Sisa komisi, misalnya karena ada proyek baru setelah pembayaran terakhir. */
    public function commissionOutstanding(): int
    {
        return max(0, (int) round((float) $this->commissionAmount()) - (int) $this->commission_paid_amount);
    }

    /** Catat nominal yang dilunasi saat ini; kosongkan bila belum dibayar. */
    public function syncCommissionPaidAmount(): void
    {
        $this->commission_paid_amount = $this->isReferral() && $this->commission_status === self::COMMISSION_SUDAH
            ? (int) round((float) $this->commissionAmount())
            : null;
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return strtoupper(collect($words)->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('')) ?: '?';
    }

    public function avatarClasses(): string
    {
        return 'bg-surface-hover text-subtle';
    }
}
