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
            ->where('relation_code', 'like', 'REL-%')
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
            $query->where('relation_code', 'like', "%{$term}%")
                ->orWhere('full_name', 'like', "%{$term}%")
                ->orWhere('nickname', 'like', "%{$term}%")
                ->orWhere('company', 'like', "%{$term}%")
                ->orWhere('position', 'like', "%{$term}%")
                ->orWhere('industry_expertise', 'like', "%{$term}%")
                ->orWhere('whatsapp_number', 'like', "%{$term}%")
                ->orWhere('email_linkedin', 'like', "%{$term}%");
        });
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
