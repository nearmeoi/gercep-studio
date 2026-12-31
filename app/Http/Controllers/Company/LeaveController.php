<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('company.leaves', [
            'leaves' => LeaveRequest::query()->with('decider:id,name')->where('user_id', $user->id)->latest('start_date')->paginate(10),
            'remaining' => LeaveRequest::remainingFor($user->id, today()->year),
            'quota' => (int) Setting::read('leave_quota'),
            'pending' => $user->isAdmin() ? LeaveRequest::pending()->with('user:id,name')->orderBy('start_date')->get() : collect(),
            'upcoming' => $user->isAdmin()
                ? LeaveRequest::approved()->with('user:id,name')->whereDate('end_date', '>=', today())->orderBy('start_date')->limit(20)->get()
                : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(LeaveRequest::TYPES))],
            // Sakit sering baru sempat dilaporkan setelah kembali bekerja.
            'start_date' => ['required', 'date', 'after_or_equal:'.today()->subDays(30)->toDateString()],
            'end_date' => ['required', 'date', 'after_or_equal:start_date', 'before_or_equal:'.today()->addYear()->toDateString()],
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'start_date.after_or_equal' => 'Tanggal mulai paling lama 30 hari yang lalu.',
            'end_date.after_or_equal' => 'Tanggal selesai harus setelah tanggal mulai.',
        ]);

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();
        $days = LeaveRequest::workdays($start, $end);
        $userId = $request->user()->id;

        DB::transaction(function () use ($data, $start, $end, $days, $userId): void {
            User::query()->lockForUpdate()->findOrFail($userId);

            $message = match (true) {
                $days === 0 => 'Tanggal itu jatuh di akhir pekan, jadi tidak perlu diajukan.',
                $start->year !== $end->year => 'Pisahkan pengajuan untuk tiap tahun karena jatah cutinya berbeda.',
                LeaveRequest::query()->where('user_id', $userId)->where('status', '!=', LeaveRequest::STATUS_DITOLAK)->between($start, $end)->exists() => 'Anda sudah punya pengajuan di tanggal tersebut.',
                $data['type'] === LeaveRequest::TYPE_CUTI && $days > LeaveRequest::remainingFor($userId, $start->year) => 'Jatah cuti tidak cukup untuk '.$days.' hari kerja.',
                default => null,
            };

            if ($message) {
                throw ValidationException::withMessages(['start_date' => $message]);
            }

            LeaveRequest::create($data + ['user_id' => $userId, 'days' => $days]);
        });

        return redirect()->route('leaves.index')->with('success', 'Pengajuan '.$days.' hari kerja terkirim.');
    }

    public function decide(Request $request, LeaveRequest $leave): RedirectResponse
    {
        // Yang sudah disetujui masih bisa ditolak bila rencananya batal.
        abort_if($leave->status === LeaveRequest::STATUS_DITOLAK, 403);

        $data = $request->validate([
            'status' => ['required', Rule::in([LeaveRequest::STATUS_DISETUJUI, LeaveRequest::STATUS_DITOLAK])],
            'decision_note' => ['nullable', 'required_if:status,'.LeaveRequest::STATUS_DITOLAK, 'string', 'max:255'],
        ], ['decision_note.required_if' => 'Tulis alasannya agar pengaju tahu.']);

        $leave->update($data + ['decided_by' => $request->user()->id, 'decided_at' => now()]);

        return back()->with('success', $leave->status === LeaveRequest::STATUS_DISETUJUI ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.');
    }

    public function destroy(Request $request, LeaveRequest $leave): RedirectResponse
    {
        abort_unless($leave->user_id === $request->user()->id, 403);

        if (! $leave->isPending()) {
            return back()->with('error', 'Pengajuan yang sudah diputuskan tidak dapat ditarik. Hubungi admin bila rencananya berubah.');
        }

        $leave->delete();

        return redirect()->route('leaves.index')->with('success', 'Pengajuan ditarik kembali.');
    }
}
