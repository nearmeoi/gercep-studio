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
            ->map(function (array $module) use ($user): ?array {
                if ($module['sidebar'] === []) {
                    return $module + ['url' => route($module['route'])];
                }

                // Modul membuka halaman pertama yang boleh diakses, dan hilang bila tidak ada.
                $first = $this->sidebarItems($module, $user, request())[0] ?? null;

                return $first === null ? null : $module + ['url' => $first['url']];
            })
            ->filter()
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
     * Baris sidebar milik satu modul. Baris yang punya tab membuka tab pertama
     * yang boleh diakses.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(array $module, User $user, Request $request): array
    {
        $resolve = function (array $item) use ($request): array {
            $item['params'] ??= [];
            $item['url'] = route($item['route'], $item['params']);
            $item['active'] = $this->isItemActive($item, $request->route()?->getName(), $request);

            return $item;
        };

        return collect($module['sidebar'] ?? [])
            ->filter(fn (array $item): bool => $this->allows($user, $item))
            ->map(function (array $item) use ($user, $resolve): ?array {
                if (empty($item['tabs'])) {
                    return $resolve($item) + ['tabs' => []];
                }

                $tabs = collect($item['tabs'])
                    ->filter(fn (array $tab): bool => $this->allows($user, $tab))
                    ->map($resolve)
                    ->values();

                return $tabs->isEmpty() ? null : [
                    'route' => $tabs[0]['route'],
                    'params' => $tabs[0]['params'],
                    'url' => $tabs[0]['url'],
                    'active' => $tabs->contains('active', true),
                    'tabs' => $tabs->all(),
                ] + $item;
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Semua halaman modul tanpa pengelompokan, untuk pencarian global.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pages(array $module, User $user, Request $request): array
    {
        return collect($this->sidebarItems($module, $user, $request))
            ->flatMap(fn (array $item): array => $item['tabs'] ?: [$item])
            ->all();
    }

    /**
     * Tab halaman serumpun. Hanya muncul di halaman daftarnya, bukan di detail.
     *
     * @return array<int, array<string, mixed>>
     */
    public function tabs(User $user, Request $request): array
    {
        $module = $this->current($request);
        $tabs = collect($module ? $this->sidebarItems($module, $user, $request) : [])->firstWhere('active', true)['tabs'] ?? [];

        return count($tabs) > 1 && in_array($request->route()?->getName(), array_column($tabs, 'route'), true) ? $tabs : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function actions(User $user): array
    {
        return collect(config('modules.actions', []))
            ->filter(fn (array $item): bool => $this->allows($user, $item))
            ->map(fn (array $item): array => $item + ['url' => route($item['route'], $item['params'] ?? [])])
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
                'url' => $module['url'],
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

        if (! $matches || Str::is($item['exclude'] ?? [], $routeName)) {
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
