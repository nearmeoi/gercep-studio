<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\User;
use App\Support\ModuleRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __invoke(Request $request, ModuleRegistry $registry): View
    {
        $user = $request->user();
        $query = trim((string) $request->query('q', ''));

        $viewableProjectIds = Project::query()
            ->get(['id'])
            ->filter(fn (Project $project): bool => Gate::forUser($user)->allows('view', $project))
            ->pluck('id');

        $badges = [
            'clients' => Client::overdueFollowUp()->count(),
            'projects' => Project::query()->where('status', Project::STATUS_BERJALAN)->count(),
            'documents' => ProjectDocument::query()->whereIn('project_id', $viewableProjectIds)->count(),
            'users' => User::query()->where('is_active', true)->count(),
        ];

        $modules = collect($registry->accessible($user))
            ->map(function (array $module) use ($badges): array {
                $badge = match ($module['key']) {
                    'clients' => $badges['clients'] > 0 ? $badges['clients'].' follow-up' : null,
                    'projects' => $badges['projects'].' berjalan',
                    'archive' => $badges['documents'].' dokumen',
                    'users' => $badges['users'].' akun aktif',
                    default => null,
                };

                return [
                    'key' => $module['key'],
                    'label' => $module['label'],
                    'description' => $module['description'],
                    'icon' => $module['icon'],
                    'tint' => $module['tint'] ?? 'info',
                    'url' => route($module['route']),
                    'badge' => $badge,
                    'search' => Str::lower($module['label'].' '.$module['description']),
                ];
            })
            ->when($query !== '', function ($modules) use ($query) {
                $needle = Str::lower($query);

                return $modules->filter(fn (array $module): bool => Str::contains($module['search'], $needle))->values();
            })
            ->values();

        $favorites = $user->favorites()
            ->get()
            ->map(fn ($favorite) => $favorite->toPayload())
            ->all();

        return view('portal.index', [
            'modules' => $modules,
            'favorites' => $favorites,
            'query' => $query,
        ]);
    }
}
