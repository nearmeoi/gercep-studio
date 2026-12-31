<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Revision;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Satu sumber untuk hal yang butuh tindakan: follow-up terlambat dan revisi
 * klien yang belum ditanggapi. Dipakai lonceng, sidebar, dan Beranda.
 */
class AttentionService
{
    private const LIMIT = 5;

    public function __construct(private readonly Request $request) {}

    /**
     * @return array{tasks: Collection<int, array<string, mixed>>, overdue_count: int, overdue: Collection<int, Client>, revision_count: int, revisions: Collection<int, Revision>, total: int}
     */
    public function for(User $user): array
    {
        $key = 'attention.'.$user->id;

        if (! $this->request->attributes->has($key)) {
            $this->request->attributes->set($key, $this->load($user));
        }

        return $this->request->attributes->get($key);
    }

    private function load(User $user): array
    {
        $overdueCount = Client::overdueFollowUp()->count();
        $revisionCount = $this->newRevisions($user)->count();

        $tasks = $this->tasks($user);

        return [
            'tasks' => $tasks,
            'overdue_count' => $overdueCount,
            'overdue' => $overdueCount === 0
                ? new Collection
                : Client::overdueFollowUp()->orderBy('next_follow_up_date')->limit(self::LIMIT)->get(),
            'revision_count' => $revisionCount,
            'revisions' => $revisionCount === 0
                ? new Collection
                : $this->newRevisions($user)->with('project:id,name')->latest('submitted_at')->limit(self::LIMIT)->get(),
            'total' => $overdueCount + $revisionCount + $tasks->sum('count'),
        ];
    }

    /**
     * Pekerjaan lain yang menunggu, satu baris per jenis. Modul baru cukup
     * menambah satu entri di sini agar muncul di lonceng dan Beranda.
     *
     * @return Collection<int, array{label: string, count: int, url: string, icon: string, tone: string}>
     */
    private function tasks(User $user): Collection
    {
        $tasks = [];

        if ($user->isFinanceTeam()) {
            $tasks[] = ['label' => 'Tagihan klien lewat jatuh tempo', 'count' => Invoice::overdue()->count(), 'url' => route('finance.invoices.index', ['status' => 'terlambat']), 'icon' => 'receipt', 'tone' => 'badge-red'];
            $tasks[] = ['label' => 'Tahap disetujui, siap ditagih', 'count' => Milestone::query()->readyToInvoice()->count(), 'url' => route('finance.invoices.index').'#siap-ditagih', 'icon' => 'flag', 'tone' => 'badge-green'];
        }

        return collect($tasks)->where('count', '>', 0)->values();
    }

    private function newRevisions(User $user): Builder
    {
        return Revision::query()
            ->where('status', Revision::STATUS_DIAJUKAN)
            ->whereHas('project', fn (Builder $project) => $project->visibleTo($user)->notArchived());
    }
}
