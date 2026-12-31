<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Project extends Model
{
    use HasFactory;

    public const STATUS_BERJALAN = 'berjalan';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_TERTUNDA = 'tertunda';

    public const STATUSES = [
        self::STATUS_BERJALAN => 'Berjalan',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_TERTUNDA => 'Tertunda',
    ];

    /**
     * The canonical phase order used everywhere in the UI.
     */
    public const PHASES = [
        'analisis' => 'Analisis Kebutuhan',
        'desain' => 'Desain',
        'development' => 'Development',
        'pengujian' => 'Pengujian',
        'deployment' => 'Deployment/Serah Terima',
    ];

    public const PHASE_SHORT = [
        'analisis' => 'Analisis',
        'desain' => 'Desain',
        'development' => 'Dev',
        'pengujian' => 'QA',
        'deployment' => 'Deploy',
    ];

    protected $fillable = [
        'client_id',
        'manager_id',
        'name',
        'description',
        'goal',
        'in_scope',
        'out_of_scope',
        'start_date',
        'deadline',
        'status',
        'progress_percent',
        'public_enabled',
        'is_conversion',
        'nilai_kontrak',
        'finance_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'deadline' => 'date',
            'progress_percent' => 'integer',
            'public_enabled' => 'boolean',
            'archived_at' => 'datetime',
            'is_conversion' => 'boolean',
            'nilai_kontrak' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Klien yang punya proyek otomatis Deal, lewat jalan mana pun proyeknya dibuat.
        static::created(function (Project $project): void {
            if ($project->client && $project->client->status !== Client::STATUS_DEAL) {
                $project->client->update(['status' => Client::STATUS_DEAL]);
            }
        });

        static::creating(function (Project $project) {
            if (! $project->public_token) {
                $project->public_token = static::newPublicToken();
            }
        });
    }

    public static function newPublicToken(): string
    {
        do {
            $token = Str::random(48);
        } while (static::where('public_token', $token)->exists());

        return $token;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')
            ->withPivot('project_role')
            ->withTimestamps();
    }

    public function finance(): HasOne
    {
        return $this->hasOne(ProjectFinance::class);
    }

    public function financeEntries(): HasMany
    {
        return $this->hasMany(FinanceEntry::class)->orderByDesc('entry_date')->orderByDesc('id');
    }

    public function scopeWithFinanceTotals(Builder $query): Builder
    {
        return $query
            ->withSum(['financeEntries as finance_inflow_total' => fn (Builder $entries) => $entries->where('type', FinanceEntry::TYPE_MASUK)], 'nominal')
            ->withSum(['financeEntries as finance_outflow_total' => fn (Builder $entries) => $entries->where('type', FinanceEntry::TYPE_KELUAR)], 'nominal')
            ->withSum(['financeEntries as finance_allocation_total' => fn (Builder $entries) => $entries->where('type', FinanceEntry::TYPE_ALOKASI)], 'nominal');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('issue_date')->latest('id');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class)->latest('due_date');
    }

    /** Penawaran yang menjadi dasar proyek ini. */
    public function quote(): HasOne
    {
        return $this->hasOne(Quote::class)->latest('id');
    }

    /** Surat Perintah Kerja untuk tiap anggota tim. */
    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class)->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProjectDocument::class)->latest('created_at');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('sort_order')->orderBy('id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('sort_order')->orderBy('due_date');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Revision::class)->orderByDesc('number');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->whereLike('name', "%{$term}%")
                ->orWhereLike('description', "%{$term}%")
                ->orWhereHas('client', fn (Builder $client) => $client->whereLike('name', "%{$term}%")
                    ->orWhereLike('company', "%{$term}%"));
        });
    }

    public function syncProgress(): void
    {
        $total = $this->tasks()->count();
        $done = $this->tasks()->where('status', Task::STATUS_DONE)->count();

        $this->forceFill([
            'progress_percent' => $total > 0 ? (int) round(($done / $total) * 100) : 0,
        ])->saveQuietly();
    }

    public function phaseStats(): array
    {
        $tasks = $this->relationLoaded('tasks') ? $this->tasks : $this->tasks()->get();

        return collect(self::PHASES)->map(function ($label, $key) use ($tasks) {
            $phaseTasks = $tasks->where('phase', $key);
            $done = $phaseTasks->where('status', Task::STATUS_DONE)->count();

            return [
                'key' => $key,
                'label' => $label,
                'short' => self::PHASE_SHORT[$key],
                'total' => $phaseTasks->count(),
                'done' => $done,
                'percent' => $phaseTasks->count() > 0 ? (int) round(($done / $phaseTasks->count()) * 100) : 0,
                'tasks' => $phaseTasks,
            ];
        })->all();
    }

    /** Semua tugas beres, tinggal ditutup. */
    public function readyToFinish(): bool
    {
        return $this->status === self::STATUS_BERJALAN && $this->progress_percent >= 100;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getPublicUrlAttribute(): ?string
    {
        return $this->public_token ? route('public.projects.show', $this->public_token) : null;
    }

    public function isPublic(): bool
    {
        return $this->public_enabled && $this->public_token !== null;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** Proyek yang masih dipakai sehari-hari; arsip hanya tampil bila diminta. */
    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /** Belum selesai dan belum diarsipkan. */
    public function scopeOngoing(Builder $query): Builder
    {
        return $query->notArchived()->where('status', '!=', self::STATUS_SELESAI);
    }

    /**
     * Staff only see projects they manage or follow; admins see everything.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if (! $user->hasModule('projects')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($user) {
            $query->where('manager_id', $user->id)
                ->orWhereHas('members', fn (Builder $members) => $members->where('users.id', $user->id));
        });
    }

    public function isMember(User $user): bool
    {
        if ($this->manager_id === $user->id) {
            return true;
        }

        if ($this->relationLoaded('members')) {
            return $this->members->contains('id', $user->id);
        }

        return $this->members()->whereKey($user->id)->exists();
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->isAdmin() || ($user->hasModule('projects') && $this->isMember($user));
    }

    /**
     * Staff can read project finance only when they are the manager or a
     * member. Finance roles bypass this scope.
     */
    public function scopeFinanceVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isFinanceTeam()) {
            return $query;
        }

        if (! $user->hasModule('projects')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($user) {
            $query->where('manager_id', $user->id)
                ->orWhereHas('members', fn (Builder $members) => $members->where('users.id', $user->id));
        });
    }

    public function isFinanceMember(User $user): bool
    {
        return $user->isFinanceTeam() || ($user->hasModule('projects') && $this->isMember($user));
    }

    public function isReferralProject(): bool
    {
        return $this->client?->isReferral() ?? false;
    }

    /** Komisi dihitung per proyek dari nilai kontraknya sendiri. */
    public function referralCommissionAmount(): ?float
    {
        if (! $this->isReferralProject() || $this->client->commission_rate === null) {
            return null;
        }

        return round($this->nilai_kontrak * ((float) $this->client->commission_rate / 100), 2);
    }

    public function doneTasksCount(): int
    {
        return $this->tasks()->where('status', Task::STATUS_DONE)->count();
    }

    public function isOverdue(): bool
    {
        return $this->deadline !== null
            && $this->deadline->lt(today())
            && $this->status !== self::STATUS_SELESAI;
    }
}
