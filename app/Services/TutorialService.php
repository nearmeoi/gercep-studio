<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Support\ModuleRegistry;
use Illuminate\Http\Request;

class TutorialService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function stepsFor(User $user): array
    {
        return collect(config('tutorial.steps', []))
            ->filter(function (array $step) use ($user): bool {
                if (! empty($step['roles']) && ! in_array($user->role, $step['roles'], true)) {
                    return false;
                }

                if (! empty($step['gate'])) {
                    if (($step['needs'] ?? null) === 'finance-project') {
                        $project = $this->financeProjectFor($user);

                        if ($project === null || ! $user->can($step['gate'], $project)) {
                            return false;
                        }
                    } elseif (! $user->can($step['gate'])) {
                        return false;
                    }
                }

                if (! empty($step['module'])) {
                    $module = app(ModuleRegistry::class)->find($step['module']);

                    if ($module === null || ! ($module['enabled'] ?? false)) {
                        return false;
                    }
                }

                return true;
            })
            ->values()
            ->map(function (array $step) use ($user): array {
                $step['url'] = $this->urlForStep($step, $user);
                $step['route_name'] = $this->routeNameForStep($step, $user);

                return $step;
            })
            ->all();
    }

    /**
     * The first project the user may read finance for. Finance roles see any
     * project; staff and PM only their own memberships.
     */
    private function financeProjectFor(User $user): ?Project
    {
        return Project::query()
            ->financeVisibleTo($user)
            ->orderBy('id')
            ->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function currentStep(User $user): ?array
    {
        $steps = $this->stepsFor($user);

        if ($steps === []) {
            return null;
        }

        foreach ($steps as $step) {
            if ($step['id'] === $user->tutorial_step) {
                return $step;
            }
        }

        return $steps[0];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function replayStep(Request $request, User $user): ?array
    {
        $steps = $this->stepsFor($user);

        if ($steps === []) {
            return null;
        }

        $stepId = $request->session()->get('tutorial_replay_step');

        foreach ($steps as $step) {
            if ($step['id'] === $stepId) {
                return $step;
            }
        }

        return $steps[0];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function nextStep(User $user, string $currentId): ?array
    {
        $steps = $this->stepsFor($user);

        foreach ($steps as $index => $step) {
            if ($step['id'] === $currentId) {
                return $steps[$index + 1] ?? null;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function previousStep(User $user, string $currentId): ?array
    {
        $steps = $this->stepsFor($user);

        foreach ($steps as $index => $step) {
            if ($step['id'] === $currentId) {
                return $index > 0 ? $steps[$index - 1] : null;
            }
        }

        return null;
    }

    public function indexOf(User $user, string $stepId): ?int
    {
        foreach ($this->stepsFor($user) as $index => $step) {
            if ($step['id'] === $stepId) {
                return $index;
            }
        }

        return null;
    }

    public function routeNameForStep(array $step, User $user): ?string
    {
        if (empty($step['route'])) {
            return null;
        }

        $needs = $step['needs'] ?? null;

        if ($needs === 'finance-project') {
            return $this->financeProjectFor($user) !== null ? 'projects.finance' : 'projects.index';
        }

        if ($needs === 'project' && ! Project::query()->visibleTo($user)->exists()) {
            return 'projects.index';
        }

        if (in_array($needs, ['client', 'deal-client'], true)) {
            $clientQuery = Client::query()->orderByRaw("CASE WHEN status = 'deal' THEN 0 ELSE 1 END")->orderBy('id');

            if ($needs === 'deal-client') {
                $clientQuery->where('status', Client::STATUS_DEAL);
            }

            if (! $clientQuery->exists()) {
                return 'clients.index';
            }
        }

        return $step['route'];
    }

    public function urlForStep(array $step, User $user): ?string
    {
        $routeName = $this->routeNameForStep($step, $user);

        if ($routeName === null) {
            return null;
        }

        $needs = $step['needs'] ?? null;

        if ($needs === 'finance-project') {
            $project = $this->financeProjectFor($user);

            return $project !== null
                ? route($routeName, $project)
                : route($routeName);
        }

        if ($needs === 'project') {
            $project = Project::query()->visibleTo($user)->orderBy('id')->first();

            if ($project !== null) {
                return route($routeName, $project);
            }
        }

        if (in_array($needs, ['client', 'deal-client'], true)) {
            $clientQuery = Client::query()->orderByRaw("CASE WHEN status = 'deal' THEN 0 ELSE 1 END")->orderBy('id');

            if ($needs === 'deal-client') {
                $clientQuery->where('status', Client::STATUS_DEAL);
            }

            if ($client = $clientQuery->first()) {
                return route($routeName, $client);
            }
        }

        return route($routeName);
    }

    /**
     * @return array{steps: array<int, array<string, mixed>>, step: array<string, mixed>, index: int, replay: bool}|null
     */
    public function payloadFor(User $user, Request $request): ?array
    {
        $steps = $this->stepsFor($user);

        if ($steps === []) {
            return null;
        }

        $replay = (bool) $request->session()->get('tutorial_replay', false);
        $step = $replay ? $this->replayStep($request, $user) : $this->currentStep($user);
        $index = 0;

        foreach ($steps as $position => $candidate) {
            if ($candidate['id'] === ($step['id'] ?? null)) {
                $index = $position;
                break;
            }
        }

        return [
            'steps' => $steps,
            'step' => $step,
            'index' => $index,
            'replay' => $replay,
        ];
    }
}
