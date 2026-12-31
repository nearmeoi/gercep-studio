<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasLineItems;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Satu calon proyek: berawal dari judul saja, lalu diberi harga, RAB, dikirim,
 * dan menjadi proyek saat klien setuju. Satu klien boleh punya berapa pun.
 */
class Quote extends Model
{
    use HasDocumentNumber, HasLineItems;

    public const NUMBER_PREFIX = 'PNW';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_TERKIRIM = 'terkirim';

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_TERKIRIM => 'Terkirim',
        self::STATUS_DITERIMA => 'Diterima',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    protected $fillable = [
        'client_id',
        'project_id',
        'title',
        'issue_date',
        'valid_until',
        'status',
        'items',
        'notes',
        'created_by',
    ];

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'valid_until' => 'date',
            'items' => 'array',
            'total' => 'integer',
            'budget' => 'array',
            'budget_total' => 'integer',
            'budgeted_at' => 'datetime',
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

    public function budgeter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'budgeted_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_DRAFT, self::STATUS_TERKIRIM]);
    }

    /** Sudah disetujui klien, tetapi proyeknya belum dibuat. */
    public function scopeReadyToStart(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DITERIMA)->whereNull('project_id');
    }

    /** Sudah ada harganya, tinggal menunggu RAB dari tim keuangan. */
    public function scopeNeedsBudget(Builder $query): Builder
    {
        return $query->open()->where('total', '>', 0)->whereNull('budgeted_at');
    }

    public function isBudgeted(): bool
    {
        return $this->budgeted_at !== null;
    }

    /**
     * Bayaran tim yang disepakati untuk proyek ini.
     *
     * @return Collection<int, array{user_id: int, role?: string|null, amount: int}>
     */
    public function budgetTeam(): Collection
    {
        return collect($this->budget['team'] ?? []);
    }

    /**
     * Biaya lain di luar bayaran tim.
     *
     * @return Collection<int, array{description: string, amount: int}>
     */
    public function budgetCosts(): Collection
    {
        return collect($this->budget['costs'] ?? []);
    }

    /**
     * @param  array<int, array{user_id: int|string, role?: string|null, amount: int|string}>  $team
     * @param  array<int, array{description: string, amount: int|string}>  $costs
     */
    public function fixBudget(array $team, array $costs, User $user): void
    {
        $budget = [
            'team' => array_values(array_map(fn (array $row): array => ['user_id' => (int) $row['user_id'], 'role' => trim($row['role'] ?? '') ?: null, 'amount' => (int) $row['amount']], $team)),
            'costs' => array_values(array_map(fn (array $row): array => ['description' => trim($row['description']), 'amount' => (int) $row['amount']], $costs)),
        ];

        $this->forceFill([
            'budget' => $budget,
            'budget_total' => collect($budget)->flatten(1)->sum('amount'),
            'budgeted_at' => now(),
            'budgeted_by' => $user->id,
        ])->save();
    }

    public function commission(): int
    {
        return $this->client->isReferral() ? (int) round($this->total * (float) $this->client->commission_rate / 100) : 0;
    }

    public function plannedProfit(): int
    {
        return $this->total - $this->budget_total - $this->commission();
    }

    /** Alasan statusnya belum bisa diubah, atau null bila boleh. */
    public function statusBlocker(string $status): ?string
    {
        return match (true) {
            $this->total === 0 => 'Penawaran masih Rp 0. Isi harganya lebih dulu.',
            $status !== self::STATUS_DITOLAK && ! $this->isBudgeted() => 'RAB belum dikunci. Tim keuangan perlu mengisinya lebih dulu.',
            default => null,
        };
    }

    public function changeStatus(string $status, User $user): void
    {
        $this->update(['status' => $status]);
        $this->client->logActivity(match ($status) {
            self::STATUS_TERKIRIM => 'Penawaran "'.$this->title.'" dikirim.',
            self::STATUS_DITERIMA => 'Klien setuju dengan "'.$this->title.'".',
            default => '"'.$this->title.'" tidak jadi.',
        }, $user);
    }

    public function canBeDeletedBy(User $user): bool
    {
        return $user->isAdmin() || $this->created_by === $user->id;
    }

    /** Langkah berikutnya dalam satu kalimat pendek, dipakai di daftar. */
    public function nextStep(): string
    {
        return match (true) {
            $this->status === self::STATUS_DITOLAK => 'Tidak jadi',
            $this->status === self::STATUS_DITERIMA => $this->project_id ? 'Sudah jadi proyek' : 'Siap dimulai',
            $this->total === 0 => 'Belum ada harga',
            ! $this->isBudgeted() => 'Menunggu RAB',
            $this->status === self::STATUS_TERKIRIM => 'Menunggu jawaban klien',
            default => 'Siap dikirim',
        };
    }

    /** Masih bisa dinegosiasikan. */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_TERKIRIM], true);
    }

    public function isExpired(): bool
    {
        return $this->isOpen() && $this->valid_until !== null && $this->valid_until->lt(today());
    }
}
