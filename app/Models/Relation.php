<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Relation extends Model
{
    use HasFactory;

    public const INTRODUCTION_SOURCES = [
        'Acara/Seminar',
        'Komunitas',
        'Kampus/Alumni',
        'Proyek Sebelumnya',
        'Media Sosial',
        'Referensi Rekan',
    ];

    public const CATEGORIES = [
        'Calon Klien Langsung',
        'Potensial Referral / Connector',
        'Mitra Kolaborasi / Vendor',
        'Keduanya (Klien & Referral)',
    ];

    /** Sebutan singkat kategori di layar; nilai yang tersimpan tidak berubah. */
    public const CATEGORY_LABELS = [
        self::CATEGORIES[0] => 'Calon klien',
        self::CATEGORIES[1] => 'Konektor',
        self::CATEGORIES[3] => 'Calon klien & konektor',
        self::CATEGORIES[2] => 'Mitra / vendor',
    ];

    /** Saringan daftar relasi. */
    public const KINDS = [
        'klien' => ['Calon klien', [self::CATEGORIES[0], self::CATEGORIES[3]]],
        'konektor' => ['Konektor', [self::CATEGORIES[1], self::CATEGORIES[3]]],
        'mitra' => ['Mitra / vendor', [self::CATEGORIES[2]]],
    ];

    public const CLOSENESS_LEVELS = [
        'Dekat / Aktif',
        'Hangat / Sesekali Kontak',
        'Baru Kenal',
    ];

    public const FOLLOWUP_STATUSES = [
        'Perlu Disapa Segera',
        'Terjadwal',
        'Menunggu Respon',
        'Selesai / Aman',
    ];

    protected $fillable = [
        'relation_code',
        'full_name',
        'nickname',
        'company',
        'position',
        'industry_expertise',
        'whatsapp_number',
        'email_linkedin',
        'introduction_source',
        'relation_category',
        'identified_needs',
        'closeness_level',
        'last_interaction_date',
        'last_interaction_type',
        'next_followup_date',
        'followup_status',
        'personal_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'last_interaction_date' => 'date',
            'next_followup_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Relation $relation): void {
            if (empty($relation->relation_code)) {
                $relation->relation_code = static::generateNextCode();
            }
        });

        static::saving(function (Relation $relation): void {
            if (! empty($relation->whatsapp_number)) {
                $relation->whatsapp_number = static::normalizeWhatsappNumber($relation->whatsapp_number);
            }
        });
    }

    public static function generateNextCode(): string
    {
        $latest = static::query()
            ->whereLike('relation_code', 'REL-%')
            ->orderByDesc('id')
            ->value('relation_code');

        $nextNumber = 1;

        if ($latest && preg_match('/REL-(\d+)/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $code = sprintf('REL-%03d', $nextNumber++);
        } while (static::query()->where('relation_code', $code)->exists());

        return $code;
    }

    public static function normalizeWhatsappNumber(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '620')) {
            return '62'.substr($digits, 3);
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class)->latest('updated_at')->latest('id');
    }

    public function interactionLogs(): HasMany
    {
        return $this->hasMany(InteractionLog::class)->latest('interaction_date')->latest('id');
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
            $query->whereLike('relation_code', "%{$term}%")
                ->orWhereLike('full_name', "%{$term}%")
                ->orWhereLike('nickname', "%{$term}%")
                ->orWhereLike('company', "%{$term}%")
                ->orWhereLike('position', "%{$term}%")
                ->orWhereLike('industry_expertise', "%{$term}%")
                ->orWhereLike('whatsapp_number', "%{$term}%")
                ->orWhereLike('email_linkedin', "%{$term}%");
        });
    }

    /** Waktunya menyapa: ditandai segera, atau jadwalnya sudah lewat. */
    public function scopeNeedsGreeting(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->where('followup_status', self::FOLLOWUP_STATUSES[0])
            ->orWhereDate('next_followup_date', '<', today()));
    }

    public function needsGreeting(): bool
    {
        return $this->followup_status === self::FOLLOWUP_STATUSES[0] || ($this->next_followup_date?->lt(today()) ?? false);
    }

    public function canBecomeClient(): bool
    {
        return in_array($this->relation_category, self::KINDS['klien'][1], true);
    }

    /** Catat obrolan dengan relasi sekaligus jadwal menyapa berikutnya. */
    public function recordInteraction(User $user, string $summary, mixed $nextDate, ?string $type = null, mixed $date = null, ?string $status = null): void
    {
        $date ??= today();
        $type ??= InteractionLog::TYPES[0];

        $this->interactionLogs()->create([
            'user_id' => $user->id,
            'interaction_date' => $date,
            'interaction_type' => $type,
            'summary' => $summary,
            'next_followup_date' => $nextDate,
        ]);

        $this->update([
            'last_interaction_date' => $date,
            'last_interaction_type' => $type,
            'next_followup_date' => $nextDate,
            'followup_status' => $status ?? self::FOLLOWUP_STATUSES[1],
        ]);
    }

    /** Data klien untuk orang yang sama; dibuat dari data relasi bila belum ada. */
    public function toClient(User $user): Client
    {
        return $this->clients()->where('source', Client::SOURCE_DIRECT)->first() ?? Client::create([
            'name' => mb_substr($this->full_name, 0, 120),
            'company' => $this->company,
            'whatsapp' => $this->whatsapp_number,
            'email' => filter_var($this->email_linkedin, FILTER_VALIDATE_EMAIL) ?: null,
            'needs_notes' => $this->identified_needs,
            'source' => Client::SOURCE_DIRECT,
            'status' => Client::STATUS_BARU,
            'relation_id' => $this->id,
            'created_by' => $user->id,
        ]);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORY_LABELS[$this->relation_category] ?? $this->relation_category;
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->nickname ?: $this->full_name;
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        if (empty($this->whatsapp_number)) {
            return null;
        }

        $message = "Halo {$this->display_name}, apa kabar? Semoga sehat selalu. Kapan-kapan kita ngobrol santai lagi.";

        return 'https://wa.me/'.$this->whatsapp_number.'?text='.rawurlencode($message);
    }
}
