<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak halaman modul yang tidak dibuka untuk akun ini, sesuai config/access.php.
 */
class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(self::allows($request->user(), (string) $request->route()?->getName()), 403);

        return $next($request);
    }

    public static function allows(User $user, string $routeName): bool
    {
        $rule = self::ruleFor($routeName);

        if ($rule === null) {
            return false;
        }

        return isset($rule['any'])
            ? collect($rule['any'])->contains(fn (string $module): bool => $user->hasModule($module))
            : collect($rule['all'])->every(fn (string $module): bool => $user->hasModule($module));
    }

    /**
     * @return array<string, array<int, string>>|null
     */
    public static function ruleFor(string $routeName): ?array
    {
        return collect(config('access.rules'))->first(fn (array $rule): bool => Str::is($rule['routes'], $routeName));
    }
}
