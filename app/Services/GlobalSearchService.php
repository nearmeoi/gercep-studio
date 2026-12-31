<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\Quote;
use App\Models\Relation;
use App\Models\Revision;
use App\Models\Task;
use App\Models\User;
use App\Support\ModuleRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class GlobalSearchService
{
    private const GROUP_LIMIT = 5;

    private const MAX_TERM_LENGTH = 80;

    /**
     * The menu groups shown before the user types a keyword.
     */
    public function menuGroups(User $user): array
    {
        return $this->presentGroups([$this->menuGroup($user)]);
    }

    /**
     * Search every indexed area the user is allowed to see.
     */
    public function search(?string $term, User $user): array
    {
        $term = $this->normalizeTerm($term);

        if ($term === '') {
            $groups = $this->menuGroups($user);

            return [
                'groups' => $groups,
                'total' => $this->countGroups($groups),
            ];
        }

        $groups = [
            $this->menuGroup($user, $term),
            $this->projectGroup($term, $user),
            $user->hasModule('sales') ? $this->clientGroup($term) : null,
            $user->hasModule('relations') ? $this->relationGroup($term) : null,
            $user->hasModule('sales') ? $this->quoteGroup($term) : null,
            $user->hasModule('assets') ? $this->assetGroup($term) : null,
            $user->isFinanceTeam() ? $this->invoiceGroup($term) : null,
            $user->hasModule('contracts') ? $this->contractGroup($term) : null,
        ];

        if ($user->isAdmin()) {
            $groups[] = $this->userGroup($term, $user);
        }

        $groups = array_merge($groups, [
            $this->taskGroup($term, $user),
            $this->milestoneGroup($term, $user),
            $this->revisionGroup($term, $user),
            $this->documentGroup($term, $user),
        ]);

        $groups = $this->presentGroups($groups);

        return [
            'groups' => $groups,
            'total' => $this->countGroups($groups),
        ];
    }

    /**
     * @return array<int, array{key: string, label: string, items: array<int, array<string, string>>}>
     */
    private function presentGroups(array $groups): array
    {
        return collect($groups)
            ->filter(fn (?array $group) => $group !== null && $group['items'] !== [])
            ->values()
            ->all();
    }

    private function countGroups(array $groups): int
    {
        return collect($groups)->sum(fn (array $group) => count($group['items']));
    }

    private function normalizeTerm(?string $term): string
    {
        $term = preg_replace('/\s+/', ' ', trim((string) $term)) ?? '';

        return mb_substr($term, 0, self::MAX_TERM_LENGTH);
    }

    private function menuGroup(User $user, string $term = ''): ?array
    {
        $items = collect($this->menuItems($user));

        if ($term !== '') {
            $needle = mb_strtolower($term);

            $items = $items->filter(function (array $item) use ($needle) {
                $haystack = mb_strtolower($item['label'].' '.$item['meta'].' '.$item['badge']);

                return str_contains($haystack, $needle);
            })->sortBy(fn (array $item): int => str_contains(mb_strtolower($item['label']), $needle) ? 0 : 1);
        }

        return $this->makeGroup('menu', 'Menu & fungsi', $items->values()->all());
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function menuItems(User $user): array
    {
        $registry = app(ModuleRegistry::class);
        $items = [];

        foreach ($registry->accessible($user) as $module) {
            $items[] = $this->item(
                'module-'.$module['key'],
                $module['label'],
                $module['description'],
                'Modul',
                $module['url'],
                $module['icon'],
            );

            foreach ($registry->pages($module, $user, request()) as $sidebar) {
                if ($sidebar['route'] === $module['route'] && $sidebar['params'] === []) {
                    continue;
                }

                $items[] = $this->item(
                    'menu-'.$module['key'].'-'.Str::slug($sidebar['label']),
                    $sidebar['label'],
                    $module['label'].' · '.$module['description'],
                    ! empty($sidebar['params']) ? 'Fungsi' : 'Halaman',
                    $sidebar['url'],
                    $sidebar['icon'],
                );
            }
        }

        foreach ($registry->actions($user) as $action) {
            $items[] = $this->item(
                'action-'.Str::slug($action['label']),
                $action['label'],
                'Fungsi cepat',
                'Fungsi',
                $action['url'],
                $action['icon'],
            );
        }

        return $items;
    }

    private function projectGroup(string $term, User $user): ?array
    {
        $projects = Project::query()
            ->visibleTo($user)
            ->with('client:id,name,company')
            ->search($term)
            ->latest('updated_at')
            ->limit(self::GROUP_LIMIT)
            ->get();

        return $this->makeGroup('projects', 'Proyek', $projects->map(function (Project $project) {
            return $this->item(
                'project-'.$project->id,
                $project->name,
                $this->meta([
                    $project->client?->company ?: $project->client?->name,
                    $project->status_label,
                    $project->progress_percent.'% selesai',
                ]),
                'Proyek',
                route('projects.show', $project),
                'folder',
            );
        })->all());
    }

    private function clientGroup(string $term): ?array
    {
        $clients = Client::query()
            ->withSalesCounts()
            ->search($term)
            ->latest('updated_at')
            ->limit(self::GROUP_LIMIT)
            ->get();

        return $this->makeGroup('clients', 'Klien', $clients->map(function (Client $client) {
            return $this->item(
                'client-'.$client->id,
                $client->name,
                $this->meta([
                    $client->company,
                    Client::GROUPS[$client->group()],
                    $client->interest_label,
                ]),
                'Klien',
                route('clients.show', $client),
                'users',
            );
        })->all());
    }

    private function relationGroup(string $term): ?array
    {
        $relations = Relation::query()
            ->search($term)
            ->withCount(['clients as referrals_count' => fn (Builder $query) => $query->where('source', Client::SOURCE_REFERRAL)])
            ->orderBy('full_name')
            ->limit(self::GROUP_LIMIT)
            ->get();

        return $this->makeGroup('relations', 'Relasi', $relations->map(function (Relation $relation) {
            return $this->item(
                'relation-'.$relation->id,
                $relation->full_name,
                $this->meta([
                    $relation->relation_code,
                    $relation->company,
                    $relation->relation_category,
                    $relation->referrals_count.' referral',
                ]),
                'Relasi',
                route('relations.show', $relation),
                'link',
            );
        })->all());
    }

    private function quoteGroup(string $term): ?array
    {
        return $this->makeGroup('quotes', 'Penawaran', $this->documentMatches(Quote::query(), $term)
            ->map(fn (Quote $quote) => $this->item(
                'quote-'.$quote->id,
                $quote->title,
                $this->meta([$quote->number, $quote->client->company ?: $quote->client->name, Quote::STATUSES[$quote->status]]),
                'Penawaran',
                route('quotes.show', $quote),
                'file-text',
            ))->all());
    }

    private function assetGroup(string $term): ?array
    {
        return $this->makeGroup('assets', 'Inventaris', Asset::query()->with('holder:id,name')
            ->whereAny(['code', 'name', 'serial_number'], 'like', '%'.addcslashes($term, '%_\\').'%')
            ->limit(self::GROUP_LIMIT)
            ->get()
            ->map(fn (Asset $asset) => $this->item('asset-'.$asset->id, $asset->name, $this->meta([$asset->code, $asset->holder?->name]), 'Inventaris', route('assets.show', $asset), 'package'))
            ->all());
    }

    private function contractGroup(string $term): ?array
    {
        return $this->makeGroup('contracts', 'Kontrak', Contract::query()
            ->whereAny(['number', 'title', 'party_name'], 'like', '%'.addcslashes($term, '%_\\').'%')
            ->limit(self::GROUP_LIMIT)
            ->get()
            ->map(fn (Contract $contract) => $this->item('contract-'.$contract->id, $contract->title, $this->meta([$contract->number, $contract->party_name]), 'Kontrak', route('contracts.show', $contract), 'file-text'))
            ->all());
    }

    private function invoiceGroup(string $term): ?array
    {
        return $this->makeGroup('invoices', 'Tagihan', $this->documentMatches(Invoice::query(), $term)
            ->map(fn (Invoice $invoice) => $this->item(
                'invoice-'.$invoice->id,
                $invoice->title,
                $this->meta([$invoice->number, $invoice->client->company ?: $invoice->client->name, Invoice::DISPLAY_STATUSES[$invoice->display_status]]),
                'Tagihan',
                route('finance.invoices.show', $invoice),
                'receipt',
            ))->all());
    }

    /** Pencarian yang sama untuk tagihan dan penawaran: nomor, judul, atau klien. */
    private function documentMatches(Builder $query, string $term): Collection
    {
        $like = $this->like($term);

        return $query
            ->with('client:id,name,company')
            ->where(fn (Builder $query) => $query
                ->whereLike('number', $like)
                ->orWhereLike('title', $like)
                ->orWhereHas('client', fn (Builder $client) => $client->whereLike('name', $like)->orWhereLike('company', $like)))
            ->latest('issue_date')
            ->limit(self::GROUP_LIMIT)
            ->get();
    }

    private function taskGroup(string $term, User $user): ?array
    {
        $like = $this->like($term);

        $tasks = Task::query()
            ->visibleTo($user)
            ->with(['project:id,name', 'assignee:id,name'])
            ->where(function (Builder $query) use ($like) {
                $query->whereLike('title', $like)
                    ->orWhereLike('status', $like)
                    ->orWhereHas('project', fn (Builder $project) => $project->whereLike('name', $like))
                    ->orWhereHas('assignee', fn (Builder $assignee) => $assignee->whereLike('name', $like));
            })
            ->latest('updated_at')
            ->limit(self::GROUP_LIMIT)
            ->get();

        return $this->makeGroup('tasks', 'Tugas', $tasks->map(function (Task $task) {
            return $this->item(
                'task-'.$task->id,
                $task->title,
                $this->meta([
                    $task->project?->name,
                    Task::STATUSES[$task->status] ?? $task->status,
                    $task->assignee?->name,
                ]),
                'Tugas',
                route('tasks.edit', $task),
                'check-square',
            );
        })->all());
    }

    private function milestoneGroup(string $term, User $user): ?array
    {
        $like = $this->like($term);

        $milestones = Milestone::query()
            ->with('project:id,name')
            ->whereHas('project', fn (Builder $project) => $project->visibleTo($user))
            ->where(function (Builder $query) use ($like) {
                $query->whereLike('title', $like)
                    ->orWhereHas('project', fn (Builder $project) => $project->whereLike('name', $like));
            })
            ->orderBy('due_date')
            ->limit(self::GROUP_LIMIT)
            ->get();

        return $this->makeGroup('milestones', 'Tahap', $milestones->map(function (Milestone $milestone) {
            return $this->item(
                'milestone-'.$milestone->id,
                $milestone->title,
                $this->meta([
                    $milestone->project?->name,
                    $milestone->due_date?->translatedFormat('d M Y'),
                    $milestone->is_completed ? 'Selesai' : 'Belum selesai',
                ]),
                'Tahap',
                route('projects.show', $milestone->project_id).'#milestone',
                'flag',
            );
        })->all());
    }

    private function revisionGroup(string $term, User $user): ?array
    {
        $like = $this->like($term);

        $revisions = Revision::query()
            ->with('project:id,name')
            ->whereHas('project', fn (Builder $project) => $project->visibleTo($user))
            ->where(function (Builder $query) use ($like) {
                $query->whereLike('title', $like)
                    ->orWhereLike('description', $like)
                    ->orWhereHas('project', fn (Builder $project) => $project->whereLike('name', $like));
            })
            ->latest('submitted_at')
            ->limit(self::GROUP_LIMIT)
            ->get();

        return $this->makeGroup('revisions', 'Revisi', $revisions->map(function (Revision $revision) {
            return $this->item(
                'revision-'.$revision->id,
                $revision->title,
                $this->meta([
                    $revision->project?->name,
                    'Revisi #'.$revision->number,
                    $revision->status_label,
                ]),
                'Revisi',
                route('projects.show', $revision->project_id).'#revisi',
                'refresh',
            );
        })->all());
    }

    private function documentGroup(string $term, User $user): ?array
    {
        $like = $this->like($term);

        $documents = ProjectDocument::query()
            ->with('project:id,name')
            ->whereHas('project', fn (Builder $project) => $project->visibleTo($user))
            ->where(function (Builder $query) use ($like) {
                $query->whereLike('title', $like)
                    ->orWhereLike('original_name', $like)
                    ->orWhereHas('project', fn (Builder $project) => $project->whereLike('name', $like));
            })
            ->latest('created_at')
            ->limit(self::GROUP_LIMIT)
            ->get();

        return $this->makeGroup('documents', 'Dokumen', $documents->map(function (ProjectDocument $document) {
            return $this->item(
                'document-'.$document->id,
                $document->title,
                $this->meta([
                    $document->project?->name,
                    $document->category_label,
                    $document->original_name,
                ]),
                'Dokumen',
                route('projects.archive', $document->project_id),
                'archive',
            );
        })->all());
    }

    private function userGroup(string $term, User $actor): ?array
    {
        $like = $this->like($term);
        $roleKeys = collect(User::ROLES)
            ->filter(fn (string $label) => str_contains(mb_strtolower($label), mb_strtolower($term)))
            ->keys()
            ->all();

        $users = User::query()
            ->when(! $actor->isSuperadmin(), fn (Builder $query) => $query->where('role', '!=', User::ROLE_SUPERADMIN))
            ->where(function (Builder $query) use ($like, $roleKeys) {
                $query->whereLike('name', $like)
                    ->orWhereLike('employee_code', $like)
                    ->orWhereLike('email', $like)
                    ->orWhereLike('role', $like)
                    ->orWhereIn('role', $roleKeys);
            })
            ->orderBy('name')
            ->limit(self::GROUP_LIMIT)
            ->get();

        return $this->makeGroup('users', 'Pengguna', $users->map(function (User $user) {
            return $this->item(
                'user-'.$user->id,
                $user->name,
                $this->meta([
                    $user->employee_code,
                    $user->role_label,
                    $user->email,
                ]),
                'Pengguna',
                route('users.edit', $user),
                'user',
            );
        })->all());
    }

    private function makeGroup(string $key, string $label, array $items): ?array
    {
        if ($items === []) {
            return null;
        }

        return [
            'key' => $key,
            'label' => $label,
            'items' => $items,
        ];
    }

    /**
     * @param  array<int, string|null>  $parts
     */
    private function meta(array $parts): string
    {
        return collect($parts)->filter(fn ($part) => $part !== null && $part !== '')->implode(' · ');
    }

    /**
     * @return array<string, string>
     */
    private function item(string $key, string $label, string $meta, string $badge, string $url, string $icon): array
    {
        return compact('key', 'label', 'meta', 'badge', 'url', 'icon');
    }

    private function like(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
    }
}
