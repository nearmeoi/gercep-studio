<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\ModuleRegistry;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman pertama setelah masuk: pintu ke setiap modul yang dibuka untuk akun ini.
 */
class PortalController extends Controller
{
    public function __invoke(Request $request, ModuleRegistry $registry): View
    {
        $user = $request->user();

        return view('portal', [
            'modules' => collect($registry->accessible($user))
                ->map(fn (array $module): array => $module + ['status' => $this->status($module['key'], $user) ?? $module['description']])
                ->values(),
        ]);
    }

    /** Satu kalimat keadaan terkini per modul, tanpa nominal. */
    private function status(string $module, User $user): ?string
    {
        return match ($module) {
            'home' => $this->count(
                Task::query()->visibleTo($user)->whereHas('project', fn ($project) => $project->notArchived())->pending()->where('assignee_id', $user->id)->count(),
                'tugas menunggu Anda', 'Tidak ada tugas yang menunggu',
            ),
            'executive' => 'Keadaan studio '.today()->translatedFormat('F Y'),
            'sales' => $user->hasModule('sales') ? $this->count(Client::overdueFollowUp()->count(), 'follow-up terlambat', 'Semua follow-up sesuai jadwal') : null,
            'projects' => $this->count(Project::query()->visibleTo($user)->notArchived()->where('status', Project::STATUS_BERJALAN)->count(), 'proyek berjalan', 'Belum ada proyek berjalan'),
            'finance' => $this->count(Invoice::overdue()->count(), 'tagihan lewat jatuh tempo', 'Tidak ada tagihan yang terlambat'),
            'company' => $user->hasModule('attendance') ? $this->count(Attendance::query()->whereDate('work_date', today())->count(), 'orang sudah absen hari ini', 'Belum ada yang absen hari ini') : null,
            default => null,
        };
    }

    private function count(int $count, string $some, string $none): string
    {
        return $count > 0 ? "{$count} {$some}" : $none;
    }
}
