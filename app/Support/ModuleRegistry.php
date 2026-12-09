<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ModuleRegistry
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return config('modules.modules', []);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function enabled(): array
    {
        return collect($this->all())
            ->filter(fn (array $module): bool => (bool) ($module['enabled'] ?? false))
            ->all();
    }

    /**
     * Modules the user may open, in registry order.
     *
     * @return array<string, array<string, mixed>>
     */
    public function accessible(User $user): array
    {
        return collect($this->enabled())
            ->filter(fn (array $module): bool => $this->allows($user, $module))
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function current(Request $request): ?array
    {
        $routeName = $request->route()?->getName();

        if ($routeName === null) {
            return null;
        }

        foreach ($this->all() as $module) {
            foreach ($module['routes'] ?? [] as $pattern) {
                if (Str::is($pattern, $routeName)) {
                    return $module['enabled'] ? $module : null;
                }
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(array $module, User $user, Request $request): array
    {
        $routeName = $request->route()?->getName();

        return collect($module['sidebar'] ?? [])
            ->filter(fn (array $item): bool => $this->allows($user, $item))
            ->map(function (array $item) use ($routeName, $request): array {
                $params = $item['params'] ?? [];

                $item['params'] = $params;
                $item['url'] = route($item['route'], $params);
                $item['active'] = $this->isItemActive($item, $routeName, $request);

                return $item;
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function accountItems(User $user): array
    {
        return collect(config('modules.account', []))
            ->filter(fn (array $item): bool => $this->allows($user, $item))
            ->map(function (array $item) use ($user): array {
                $params = ! empty($item['current_user']) ? [$user] : [];

                $item['url'] = route($item['route'], $params);

                return $item;
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function navigation(User $user, Request $request): array
    {
        $current = $this->current($request);

        return collect($this->accessible($user))
            ->map(fn (array $module): array => [
                'key' => $module['key'],
                'label' => $module['label'],
                'description' => $module['description'],
                'icon' => $module['icon'],
                'tint' => $module['tint'] ?? 'info',
                'url' => route($module['route']),
                'active' => $current !== null && $current['key'] === $module['key'],
            ])
            ->values()
            ->all();
    }

    private function allows(User $user, array $definition): bool
    {
        if (! empty($definition['roles']) && ! in_array($user->role, $definition['roles'], true)) {
            return false;
        }

        if (! empty($definition['gate']) && ! Gate::forUser($user)->allows($definition['gate'])) {
            return false;
        }

        return true;
    }

    private function isItemActive(array $item, ?string $routeName, Request $request): bool
    {
        if ($routeName === null) {
            return false;
        }

        $matches = collect($item['active'] ?? [])
            ->contains(fn (string $pattern): bool => Str::is($pattern, $routeName));

        if (! $matches) {
            return false;
        }

        foreach ($item['query'] ?? [] as $key) {
            if (! $request->boolean($key)) {
                return false;
            }
        }

        foreach ($item['exclude_query'] ?? [] as $key) {
            if ($request->boolean($key)) {
                return false;
            }
        }

        return true;
    }
}
