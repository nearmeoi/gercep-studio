<?php

namespace App\Http\Middleware;

use App\Services\TutorialService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTutorialStep
{
    public function __construct(private readonly TutorialService $tutorial) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $request->isMethod('GET') || $request->expectsJson()) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        if ($routeName === null || str_starts_with($routeName, 'tutorial.')) {
            return $next($request);
        }

        if (in_array($routeName, ['projects.archive.download', 'logout'], true)) {
            return $next($request);
        }

        $replay = (bool) $request->session()->get('tutorial_replay', false);

        if (! $replay && $user->tutorial_completed_at !== null) {
            return $next($request);
        }

        $step = $replay ? $this->tutorial->replayStep($request, $user) : $this->tutorial->currentStep($user);

        if ($step === null) {
            return $next($request);
        }

        $stepRoute = $this->tutorial->routeNameForStep($step, $user);

        if ($stepRoute === null || $stepRoute === $routeName) {
            return $next($request);
        }

        $url = $this->tutorial->urlForStep($step, $user);

        if ($url === null) {
            return $next($request);
        }

        return redirect()->to($url);
    }
}
