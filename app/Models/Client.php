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

    public const INTEREST_NONE = 'tidak';

    /** Seberapa tertarik klien, diperbarui setiap kali dihubungi. */
    public const INTERESTS = [
        'panas' => 'Sangat tertarik',
        'hangat' => 'Tertarik',
        'dingin' => 'Masih ragu',
        self::INTEREST_NONE => 'Tidak tertarik',
    ];

    public const GROUPS = [
        'calon' => 'Calon klien',
        'aktif' => 'Klien aktif',
        'lama' => 'Klien lama',
    ];

    protected $fillable = [
        'name',
        'company',
        'whatsapp',
        'email',
        'address',
        'needs_notes',
        'interest',
        'helped_before',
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
            'helped_before' => 'boolean',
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

    /** Kontak terakhir oleh orang; catatan otomatis tidak dihitung. */
    public function latestFollowUp(): HasOne
    {
        return $this->hasOne(FollowUp::class)->ofMany(
            ['follow_up_date' => 'max', 'id' => 'max'],
            fn (Builder $query) => $query->where('is_automatic', false),
        );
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
                ->orWhereHas('quotes', fn (Builder $quote) => $quote->whereLike('title', "%{$term}%"));
        });
    }

    public function scopeOverdueFollowUp(Builder $query): Builder
    {
        return $query->whereNotNull('next_follow_up_date')
            ->whereDate('next_follow_up_date', '<', today())
            ->open();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_GAGAL);
    }

    /** Hitungan yang dibutuhkan group() dan ringkasan di daftar klien. */
    public function scopeWithSalesCounts(Builder $query): Builder
    {
        return $query->withCount([
            'projects',
            'projects as active_projects_count' => fn (Builder $project) => $project->ongoing(),
            'quotes as open_quotes_count' => fn (Builder $quote) => $quote->open(),
            'quotes as ready_quotes_count' => fn (Builder $quote) => $quote->readyToStart(),
        ]);
    }

    /** Kelompok klien selalu dihitung dari proyeknya, sama dengan group(). */
    public function scopeInGroup(Builder $query, string $group): Builder
    {
        $active = fn (Builder $client) => $client
            ->whereHas('projects', fn (Builder $project) => $project->ongoing())
            ->orWhereHas('quotes', fn (Builder $quote) => $quote->readyToStart())
            ->orWhere(fn (Builder $deal) => $deal->where('status', self::STATUS_DEAL)->where('helped_before', false)->whereDoesntHave('projects'));

        return match ($group) {
            'aktif' => $query->where($active),
            'lama' => $query->whereNot($active)->where(fn (Builder $client) => $client->where('helped_before', true)->orWhereHas('projects')),
            default => $query->whereNot($active)->where('helped_before', false)->whereDoesntHave('projects'),
        };
    }

    public function group(): string
    {
        if (! array_key_exists('ready_quotes_count', $this->attributes)) {
            $this->loadCount([
                'projects',
                'projects as active_projects_count' => fn (Builder $project) => $project->ongoing(),
                'quotes as ready_quotes_count' => fn (Builder $quote) => $quote->readyToStart(),
            ]);
        }

        $helped = $this->helped_before || $this->projects_count > 0;

        return match (true) {
            $this->active_projects_count > 0 || $this->ready_quotes_count > 0 => 'aktif',
            $helped => 'lama',
            $this->status === self::STATUS_DEAL => 'aktif',
            default => 'calon',
        };
    }

    /**
     * Status klien mengikuti kejadian (dihubungi, ditawari, sepakat), jadi tim
     * tidak perlu memilihnya. Klien yang pernah sepakat tidak turun lagi.
     */
    public function syncStatus(): void
    {
        $this->status = match (true) {
            $this->status === self::STATUS_DEAL,
            $this->helped_before,
            $this->projects()->exists(),
            $this->quotes()->where('status', Quote::STATUS_DITERIMA)->exists() => self::STATUS_DEAL,
            $this->interest === self::INTEREST_NONE => self::STATUS_GAGAL,
            $this->status === self::STATUS_NEGOSIASI,
            $this->quotes()->where('status', Quote::STATUS_TERKIRIM)->exists() => self::STATUS_NEGOSIASI,
            $this->followUps()->exists() => self::STATUS_DIHUBUNGI,
            default => self::STATUS_BARU,
        };

        // Yang tidak tertarik tidak perlu diingatkan lagi.
        if ($this->interest === self::INTEREST_NONE) {
            $this->next_follow_up_date = null;
        }

        $this->save();
    }

    /** Catat kejadian ke riwayat klien, lengkap dengan siapa yang melakukannya. */
    /**
     * Satu catatan obrolan: riwayat bertambah, ketertarikan dan jadwal klien ikut terbaru.
     */
    public function recordFollowUp(User $user, string $note, ?string $interest, mixed $nextDate, mixed $date = null): void
    {
        $followUp = $this->followUps()->create([
            'user_id' => $user->id,
            'follow_up_date' => $date ?? today(),
            'note' => $note,
            'status' => $this->status,
        ]);

        $this->interest = $interest ?? $this->interest;
        $this->next_follow_up_date = $nextDate;
        $this->syncStatus();

        $followUp->update($this->only(['interest', 'status', 'next_follow_up_date']));
    }

    /** Alasan klien tidak boleh dihapus, atau null bila aman. */
    public function deletionBlocker(): ?string
    {
        return match (true) {
            $this->projects()->exists() => 'Klien masih memiliki proyek terhubung. Hapus atau pindahkan proyek terlebih dahulu.',
            $this->commissionEntries()->exists() => 'Komisi klien ini sudah tercatat di keuangan, jadi datanya perlu disimpan.',
            $this->quotes()->exists() || $this->invoices()->exists() => 'Klien masih memiliki penawaran atau tagihan, jadi riwayatnya perlu disimpan. Pilih "Tidak tertarik" bila sudah tidak aktif.',
            default => null,
        };
    }

    public function logActivity(string $note, User $user): void
    {
        $this->syncStatus();

        $this->followUps()->create([
            'user_id' => $user->id,
            'follow_up_date' => today(),
            'note' => $note,
            'next_follow_up_date' => $this->next_follow_up_date,
            'interest' => $this->interest,
            'status' => $this->status,
            'is_automatic' => true,
        ]);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getInterestLabelAttribute(): ?string
    {
        return self::INTERESTS[$this->interest] ?? null;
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
            && $this->status !== self::STATUS_GAGAL;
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
