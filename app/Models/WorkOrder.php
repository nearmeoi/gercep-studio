<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Surat Perintah Kerja: satu lembar per anggota tim yang ada di RAB. */
class WorkOrder extends Model
{
    use HasDocumentNumber;

    public const NUMBER_PREFIX = 'SPK';

    protected $fillable = ['project_id', 'user_id', 'signed_by', 'issue_date', 'scope', 'amount'];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'amount' => 'integer',
        ];
    }

    /**
     * Terbit setelah klien setuju dan RAB terkunci. Aman dipanggil ulang:
     * anggota yang sudah punya SPK tidak dibuatkan lagi.
     */
    public static function issueFor(Project $project): void
    {
        $quote = $project->quote()->first();

        if (! $quote?->isBudgeted()) {
            return;
        }

        $signer = User::query()->active()->where('role', User::ROLE_DIRECTOR)->orderBy('id')->value('id') ?? $quote->budgeted_by;
        $team = $quote->budgetTeam();

        // RAB tanpa bayaran tim: perintah kerjanya untuk penanggung jawab proyek.
        if ($team->isEmpty()) {
            $team = collect([['user_id' => $project->manager_id, 'amount' => null]]);
        }

        $members = User::query()->whereKey($team->pluck('user_id'))->pluck('id');

        foreach ($team->whereIn('user_id', $members) as $row) {
            static::query()->firstOrCreate(
                ['project_id' => $project->id, 'user_id' => $row['user_id']],
                ['signed_by' => $signer, 'issue_date' => today(), 'scope' => $project->in_scope, 'amount' => $row['amount']],
            );
        }
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }
}
