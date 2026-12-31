<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Support\AgreementTerms;
use App\Support\PrivateStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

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

    protected $fillable = ['project_id', 'signed_by', 'terms', 'title', 'party_type', 'party_name', 'start_date', 'end_date', 'value', 'file_path', 'file_name', 'notes', 'created_by'];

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
        // Isi pasal disalin saat dibuat, jadi mengubah contoh pasal tidak mengubah kontrak lama.
        static::creating(function (Contract $contract): void {
            if ($contract->isClient()) {
                $contract->terms ??= self::defaultTerms();
                $contract->signed_by ??= User::mainDirector()?->id;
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
