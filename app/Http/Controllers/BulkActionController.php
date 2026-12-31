<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Relation;
use App\Models\Task;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Aksi untuk banyak baris sekaligus. Aturannya sama dengan aksi satuan; baris
 * yang tidak memenuhi syarat dilewati dan dilaporkan, bukan menggagalkan semua.
 */
class BulkActionController extends Controller
{
    /** Jumlah hari dari sekarang; 0 berarti tidak perlu diingatkan. */
    public const CLIENT_SCHEDULES = [1 => 'Besok', 3 => '3 hari', 7 => '1 minggu', 30 => '1 bulan', 0 => 'Tidak perlu'];

    public const RELATION_SCHEDULES = [7 => '1 minggu', 30 => '1 bulan', 90 => '3 bulan', 0 => 'Tidak perlu'];

    public function clients(Request $request): RedirectResponse
    {
        $data = $this->input($request, ['perbarui', 'hapus'], [
            'note' => ['nullable', 'string', 'max:5000'],
            'interest' => ['nullable', Rule::in(array_keys(Client::INTERESTS))],
            'schedule' => ['nullable', Rule::in(array_keys(self::CLIENT_SCHEDULES))],
        ]);
        $user = $request->user();

        if ($data['action'] === 'hapus') {
            abort_unless($user->isAdmin(), 403);

            return $this->each(Client::query(), $data['ids'], 'klien dihapus', function (Client $client): ?string {
                if ($client->deletionBlocker()) {
                    return 'masih punya proyek, penawaran, atau tagihan';
                }

                $client->delete();

                return null;
            });
        }

        $note = trim($data['note'] ?? '');
        $interest = $data['interest'] ?? null;
        $scheduled = isset($data['schedule']);

        if ($note === '' && $interest === null && ! $scheduled) {
            return back()->with('error', 'Belum ada yang diubah. Isi catatan, ketertarikan, atau jadwalnya.');
        }

        return $this->each(Client::query(), $data['ids'], 'klien diperbarui', function (Client $client) use ($user, $note, $interest, $scheduled, $data): null {
            $nextDate = $scheduled ? $this->dateIn((int) $data['schedule']) : $client->next_follow_up_date;

            if ($note !== '') {
                // Baru saja dihubungi, jadi jadwal yang sudah lewat jangan terus ditagih.
                $client->recordFollowUp($user, $note, $interest, $nextDate?->lt(today()) ? today()->addDays(3) : $nextDate);

                return null;
            }

            $client->interest = $interest ?? $client->interest;
            $client->next_follow_up_date = $nextDate;
            $client->syncStatus();

            return null;
        });
    }

    public function relations(Request $request): RedirectResponse
    {
        $data = $this->input($request, ['sapa', 'klien', 'hapus'], [
            'note' => ['nullable', 'string', 'max:2000'],
            'schedule' => ['required_if:action,sapa', Rule::in(array_keys(self::RELATION_SCHEDULES))],
        ]);
        $user = $request->user();

        if ($data['action'] === 'hapus') {
            abort_unless($user->isAdmin(), 403);

            return $this->each(Relation::query(), $data['ids'], 'relasi dihapus', function (Relation $relation): ?string {
                if ($relation->clients()->exists()) {
                    return 'terhubung ke klien';
                }

                $relation->delete();

                return null;
            });
        }

        if ($data['action'] === 'klien') {
            $this->authorize('create', Client::class);

            return $this->each(Relation::query(), $data['ids'], 'relasi menjadi calon klien', fn (Relation $relation): ?string => $relation->toClient($user)->wasRecentlyCreated ? null : 'sudah ada di daftar klien');
        }

        $note = trim($data['note'] ?? '');
        $nextDate = $this->dateIn((int) $data['schedule']);

        return $this->each(Relation::query(), $data['ids'], $note === '' ? 'relasi dijadwalkan ulang' : 'sapaan dicatat', function (Relation $relation) use ($user, $note, $nextDate): null {
            $note === ''
                ? $relation->update(['next_followup_date' => $nextDate, 'followup_status' => Relation::FOLLOWUP_STATUSES[1]])
                : $relation->recordInteraction($user, $note, $nextDate);

            return null;
        });
    }

    public function quotes(Request $request): RedirectResponse
    {
        // Persetujuan klien sengaja tidak ada di sini karena langsung membuat proyek.
        $data = $this->input($request, [Quote::STATUS_TERKIRIM, Quote::STATUS_DITOLAK, 'hapus']);
        $user = $request->user();
        $query = Quote::query()->with('client');

        if ($data['action'] === 'hapus') {
            return $this->each($query, $data['ids'], 'penawaran dihapus', function (Quote $quote) use ($user): ?string {
                if ($quote->status !== Quote::STATUS_DRAFT || ! $quote->canBeDeletedBy($user)) {
                    return $quote->status !== Quote::STATUS_DRAFT ? 'bukan draf' : 'dibuat orang lain';
                }

                $quote->delete();

                return null;
            });
        }

        $sending = $data['action'] === Quote::STATUS_TERKIRIM;

        return $this->each($query, $data['ids'], $sending ? 'penawaran ditandai terkirim' : 'penawaran ditandai tidak jadi', fn (Quote $quote): ?string => $this->changeStatus($quote, $data['action'], $user));
    }

    public function projects(Request $request): RedirectResponse
    {
        $data = $this->input($request, ['status', 'arsip'], [
            'status' => ['required_if:action,status', 'nullable', Rule::in(array_keys(Project::STATUSES))],
        ]);
        $user = $request->user();
        $query = Project::query()->visibleTo($user);

        if ($data['action'] === 'arsip') {
            abort_unless($user->isAdmin(), 403);
            $restore = $request->boolean('restore');

            return $this->each($query, $data['ids'], $restore ? 'proyek dikembalikan' : 'proyek diarsipkan', function (Project $project) use ($restore): ?string {
                if ($project->isArchived() !== $restore) {
                    return $restore ? 'tidak ada di arsip' : 'sudah diarsipkan';
                }

                $project->forceFill(['archived_at' => $restore ? null : now()])->save();

                return null;
            });
        }

        return $this->each($query, $data['ids'], 'proyek ditandai '.mb_strtolower(Project::STATUSES[$data['status']]), function (Project $project) use ($data): ?string {
            if ($project->status === $data['status']) {
                return 'statusnya sudah begitu';
            }

            $project->update(['status' => $data['status']]);

            return null;
        });
    }

    public function tasks(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $data = $this->input($request, ['ubah', 'hapus'], [
            'status' => ['nullable', Rule::in(array_keys(Task::STATUSES))],
            'assignee' => ['nullable', 'integer', $request->input('assignee') === '0' ? 'in:0' : 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
        ]);
        $query = Task::query()->where('project_id', $project->id);

        if ($data['action'] === 'hapus') {
            abort_unless($request->user()->isAdmin(), 403);

            return $this->each($query, $data['ids'], 'tugas dihapus', function (Task $task): null {
                $task->delete();

                return null;
            });
        }

        $changes = array_filter(['status' => $data['status'] ?? null, 'due_date' => $data['due_date'] ?? null]);

        if (isset($data['assignee'])) {
            $changes['assignee_id'] = (int) $data['assignee'] ?: null;
        }

        if ($changes === []) {
            return back()->with('error', 'Belum ada yang diubah. Pilih status, penanggung jawab, atau tenggatnya.');
        }

        return $this->each($query, $data['ids'], 'tugas diperbarui', function (Task $task) use ($changes): null {
            $task->update($changes);

            return null;
        });
    }

    private function changeStatus(Quote $quote, string $status, User $user): ?string
    {
        if (! $quote->isOpen() || $quote->status === $status) {
            return $quote->status === $status ? 'statusnya sudah begitu' : 'sudah diputuskan';
        }

        if ($quote->statusBlocker($status)) {
            return $quote->total === 0 ? 'belum ada harga' : 'RAB belum dikunci';
        }

        $quote->changeStatus($status, $user);

        return null;
    }

    /**
     * @param  list<string>  $actions
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function input(Request $request, array $actions, array $rules = []): array
    {
        return $request->validate([
            'action' => ['required', Rule::in($actions)],
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer'],
        ] + $rules);
    }

    /**
     * Jalankan untuk tiap baris. $apply mengembalikan alasan bila baris dilewati.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<int|string>  $ids
     * @param  Closure(TModel): ?string  $apply
     */
    private function each(Builder $query, array $ids, string $done, Closure $apply): RedirectResponse
    {
        $results = DB::transaction(fn () => $query->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->map($apply));
        $skipped = $results->filter()->countBy()->map(fn (int $count, string $reason): string => $count.' '.$reason)->implode(', ');
        $changed = $results->filter(fn (?string $reason): bool => $reason === null)->count();

        return back()->with(array_filter([
            'success' => $changed > 0 ? $changed.' '.$done.'.' : null,
            'error' => $skipped !== '' ? 'Dilewati: '.$skipped.'.' : null,
        ]));
    }

    private function dateIn(int $days): ?Carbon
    {
        return $days > 0 ? today()->addDays($days) : null;
    }
}
