<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Client;
use App\Models\FinanceAccount;
use App\Models\Invoice;
use App\Models\LeaveRequest;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Angka untuk dashboard direktur: uang, proyek, penjualan, dan tim.
 */
class ExecutiveSummaryService
{
    private const MONTHS = 6;

    /** Proyek dianggap tertinggal bila progresnya sekian poin di bawah waktu yang terpakai. */
    private const BEHIND_POINTS = 20;

    public function __construct(private readonly FinanceReportService $reports) {}

    /**
     * @return array{balance: int, receivable: int, receivable_count: int, months: Collection<int, array<string, mixed>>, max: int}
     */
    public function money(): array
    {
        $unpaid = Invoice::unpaid()->get(['id', 'total', 'paid_amount']);
        $years = [];

        $months = collect(range(self::MONTHS - 1, 0))->map(function (int $ago) use (&$years): array {
            $month = today()->startOfMonth()->subMonths($ago);
            $report = $years[$month->year] ??= $this->reports->profitLoss($month->year);

            return [
                'label' => $month->translatedFormat('M'),
                'name' => $month->translatedFormat('F Y'),
                'income' => $report['income_total'][$month->month],
                'expense' => $report['expense_total'][$month->month],
                'profit' => $report['profit'][$month->month],
            ];
        });

        return [
            'balance' => FinanceAccount::active()->withBalance()->get()->sum('balance'),
            'receivable' => $unpaid->sum(fn (Invoice $invoice): int => $invoice->outstanding()),
            'receivable_count' => $unpaid->count(),
            'months' => $months,
            'max' => max(1, $months->max('income'), $months->max('expense')),
        ];
    }

    /**
     * Proyek berjalan, yang paling butuh perhatian lebih dulu.
     *
     * @return Collection<int, array{project: Project, state: string, reason: string}>
     */
    public function projects(): Collection
    {
        return Project::query()
            ->notArchived()
            ->where('status', Project::STATUS_BERJALAN)
            ->with(['client:id,name,company', 'manager:id,name'])
            ->withCount(['tasks as late_tasks_count' => fn (Builder $task) => $task->pending()->whereDate('due_date', '<', today())])
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->get()
            ->map(fn (Project $project): array => ['project' => $project] + $this->health($project))
            ->sortBy(fn (array $row): int => ['late' => 0, 'behind' => 1, 'ok' => 2][$row['state']])
            ->values();
    }

    /**
     * @return array{interests: Collection<int, array{key: ?string, label: string, count: int}>, hot: Collection<int, Client>, quotes: int, quote_value: int}
     */
    public function pipeline(): array
    {
        $counts = Client::query()->open()->selectRaw("COALESCE(interest, '') as level, COUNT(*) as aggregate")->groupBy('level')->pluck('aggregate', 'level');
        $quotes = Quote::query()->where('status', Quote::STATUS_TERKIRIM);

        return [
            'interests' => collect(Client::INTERESTS)->except(Client::INTEREST_NONE)->put('', 'Belum dinilai')
                ->map(fn (string $label, string $key): array => ['key' => $key, 'label' => $label, 'count' => (int) ($counts[$key] ?? 0)])
                ->values(),
            'hot' => Client::query()->open()->where('interest', 'panas')->with('latestFollowUp.user:id,name')->latest('updated_at')->limit(4)->get(),
            'quotes' => (clone $quotes)->count(),
            'quote_value' => (int) (clone $quotes)->sum('total'),
        ];
    }

    /**
     * @return array{members: Collection<int, array<string, mixed>>, present: int, max: int}
     */
    public function team(): array
    {
        $present = Attendance::query()->whereDate('work_date', today())->get()->keyBy('user_id');
        $away = LeaveRequest::approved()->between(today(), today())->pluck('type', 'user_id');
        $open = fn (Builder $task): Builder => $task->pending()->whereHas('project', fn (Builder $project) => $project->notArchived());

        $members = User::query()
            ->active()
            ->where('role', '!=', User::ROLE_SUPERADMIN)
            ->withCount([
                'assignedTasks as open_count' => $open,
                'assignedTasks as late_count' => fn (Builder $task) => $open($task)->whereDate('due_date', '<', today()),
            ])
            ->orderByDesc('open_count')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'user' => $user,
                'open' => $user->open_count,
                'late' => $user->late_count,
                'status' => match (true) {
                    $present->has($user->id) => Attendance::PLACES[$present[$user->id]->place],
                    $away->has($user->id) => LeaveRequest::TYPES[$away[$user->id]],
                    default => 'Belum absen',
                },
                'present' => $present->has($user->id),
            ]);

        return ['members' => $members, 'present' => $members->where('present', true)->count(), 'max' => max(1, $members->max('open') ?? 0)];
    }

    /**
     * @return array{state: string, reason: string}
     */
    private function health(Project $project): array
    {
        if ($project->isOverdue()) {
            return ['state' => 'late', 'reason' => 'Lewat '.(int) $project->deadline->diffInDays(today()).' hari'];
        }

        if ($project->late_tasks_count > 0) {
            return ['state' => 'behind', 'reason' => $project->late_tasks_count.' tugas telat'];
        }

        if ($project->start_date && $project->deadline && $project->deadline->gt($project->start_date)) {
            $elapsed = $project->start_date->diffInDays(today()) / $project->start_date->diffInDays($project->deadline) * 100;

            if ($elapsed - $project->progress_percent > self::BEHIND_POINTS) {
                return ['state' => 'behind', 'reason' => 'Progres tertinggal'];
            }
        }

        return ['state' => 'ok', 'reason' => 'Sesuai rencana'];
    }
}
