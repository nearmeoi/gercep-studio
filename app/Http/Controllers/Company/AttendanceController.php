<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $month = preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan'))
            ? Carbon::createFromFormat('!Y-m', $request->query('bulan'))
            : today()->startOfMonth();
        $inMonth = fn ($query) => $query
            ->whereDate('work_date', '>=', $month)
            ->whereDate('work_date', '<=', $month->copy()->endOfMonth());
        $team = User::query()->active()->orderBy('name')->get();

        return view('company.attendance', [
            'month' => $month,
            'current' => Attendance::currentFor($user),
            'mine' => $inMonth(Attendance::query()->where('user_id', $user->id))->latest('work_date')->get(),
            'team' => $team,
            'present' => Attendance::query()->whereDate('work_date', today())->get()->keyBy('user_id'),
            'away' => LeaveRequest::approved()->between(today(), today())->pluck('user_id')->flip(),
            'recap' => $user->isAdmin() ? $this->recap($team, $month, $inMonth(Attendance::query())->get()) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $place = $request->validate(['place' => ['required', Rule::in(array_keys(Attendance::PLACES))]])['place'];

        $attendance = Attendance::query()->where('user_id', $request->user()->id)->whereDate('work_date', today())->first()
            ?? Attendance::query()->createOrFirst(
                ['user_id' => $request->user()->id, 'work_date' => today()],
                ['checked_in_at' => now(), 'place' => $place],
            );

        return back()->with(...($attendance->wasRecentlyCreated
            ? ['success', 'Tercatat masuk pukul '.$attendance->checked_in_at->format('H.i').'. Selamat bekerja!']
            : ['error', 'Anda sudah absen hari ini.']));
    }

    public function checkout(Request $request): RedirectResponse
    {
        $attendance = Attendance::currentFor($request->user());

        if (! $attendance?->isOpen()) {
            return back()->with('error', 'Belum ada absen masuk yang bisa ditutup.');
        }

        $attendance->update(['checked_out_at' => now()]);

        return back()->with('success', 'Hari ini '.$attendance->duration_label.'. Selamat beristirahat!');
    }

    /** Membatalkan absen pulang yang tidak sengaja tertekan. */
    public function reopen(Request $request): RedirectResponse
    {
        $attendance = Attendance::query()->where('user_id', $request->user()->id)->whereDate('work_date', today())->first();

        if ($attendance === null || $attendance->isOpen()) {
            return back()->with('error', 'Tidak ada absen pulang hari ini yang bisa dibatalkan.');
        }

        $attendance->update(['checked_out_at' => null]);

        return back()->with('success', 'Absen pulang dibatalkan. Jam kerja berjalan lagi.');
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function recap(Collection $team, Carbon $month, Collection $attendances): Collection
    {
        $end = $month->copy()->endOfMonth()->startOfDay();
        $byUser = $attendances->groupBy('user_id');
        $leaves = LeaveRequest::approved()->between($month, $end)->get()->groupBy('user_id');

        return $team->map(function (User $user) use ($byUser, $leaves, $month, $end): array {
            $days = $byUser->get($user->id, collect());
            $off = $leaves->get($user->id, collect())->groupBy('type')->map(fn (Collection $group): int => $group->sum(
                fn (LeaveRequest $leave): int => LeaveRequest::workdays($leave->start_date->max($month), $leave->end_date->min($end))
            ));

            return [
                'user' => $user,
                'kantor' => $days->where('place', 'kantor')->count(),
                'remote' => $days->where('place', 'remote')->count(),
            ] + collect(LeaveRequest::TYPES)->map(fn (string $label, string $type): int => $off[$type] ?? 0)->all();
        });
    }
}
