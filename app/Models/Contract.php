<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Support\AgreementTerms;
use App\Support\PrivateStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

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

    /** Saringan di daftar: masa berlaku ditambah yang belum ditandatangani. */
    public const FILTERS = ['belum_ttd' => 'Belum ditandatangani'] + self::DISPLAY_STATUSES;

    protected $fillable = ['project_id', 'signed_by', 'terms', 'title', 'party_type', 'party_name', 'start_date', 'end_date', 'value', 'file_path', 'file_name', 'notes', 'created_by'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'signed_at' => 'datetime',
            'value' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Isi pasal disalin saat dibuat, jadi mengubah contoh pasal tidak mengubah kontrak lama.
        static::creating(function (Contract $contract): void {
            if ($contract->isClient()) {
                $contract->terms ??= self::defaultTerms();
                $contract->signed_by ??= User::mainDirector()?->id;
            }
        });

        // Mengunggah PDF atau foto berarti kontraknya sudah ditandatangani; berkas Word masih konsep.
        static::saving(function (Contract $contract): void {
            if ($contract->isDirty('file_path')) {
                $isDraft = $contract->file_path === null || Str::endsWith(Str::lower((string) $contract->file_name), ['.doc', '.docx']);
                $contract->signed_at = $isDraft ? null : now();
            }
        });

        static::deleted(function (Contract $contract): void {
            if ($contract->file_path) {
                PrivateStorage::disk()->delete($contract->file_path);
            }
        });
    }

    public static function defaultTerms(): string
    {
        return Setting::read('contract_terms') ?: AgreementTerms::DEFAULT;
    }

    /** Perjanjian dengan klien terbit setelah harga disetujui dan RAB terkunci; tidak dobel bila sudah ada. */
    public static function issueFor(Project $project): void
    {
        $quote = $project->quote()->with('client')->first();

        if (! $quote?->isBudgeted() || static::query()->where('project_id', $project->id)->where('party_type', 'klien')->exists()) {
            return;
        }

        static::create([
            'project_id' => $project->id,
            'title' => mb_substr('Perjanjian '.$project->name, 0, 160),
            'party_type' => 'klien',
            'party_name' => mb_substr($quote->client->company ?: $quote->client->name, 0, 120),
            'start_date' => today(),
            'value' => $quote->total,
            'created_by' => $quote->budgeted_by,
        ]);
    }

    public function isClient(): bool
    {
        return $this->party_type === 'klien';
    }

    public function isSigned(): bool
    {
        return $this->signed_at !== null;
    }

    public function needsSignature(): bool
    {
        return $this->isClient() && ! $this->isSigned();
    }

    /** Satu label yang paling perlu diketahui: tanda tangan dulu, baru masa berlaku. */
    public function getBadgeStatusAttribute(): string
    {
        return match (true) {
            $this->needsSignature() => 'belum_ttd',
            $this->display_status !== 'aktif' => $this->display_status,
            $this->isSigned() => 'ttd',
            default => 'aktif',
        };
    }

    /** @return Collection<int, array{title: string, points: list<string>}> */
    public function articles(): Collection
    {
        return AgreementTerms::articles($this->terms ?: self::defaultTerms());
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function scopeDisplayStatus(Builder $query, string $status): Builder
    {
        $notice = today()->addDays(self::NOTICE_DAYS);

        return match ($status) {
            'belum_ttd' => $query->where('party_type', 'klien')->whereNull('signed_at'),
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
