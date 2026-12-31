<?php

namespace App\Http\Controllers;

use App\Services\TutorialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TutorialController extends Controller
{
    public function __construct(private readonly TutorialService $tutorial) {}

    public function progress(Request $request): JsonResponse
    {
        $data = $request->validate([
            'step' => ['required', 'string', 'max:64'],
            'direction' => ['nullable', 'in:next,back'],
        ]);

        $user = $request->user();
        $visibleIds = array_column($this->tutorial->steps(), 'id');

        if (! in_array($data['step'], $visibleIds, true)) {
            throw ValidationException::withMessages([
                'step' => 'Langkah tutorial tidak valid.',
            ]);
        }

        $replay = (bool) $request->session()->get('tutorial_replay', false);
        $direction = $data['direction'] ?? 'next';
        $next = $direction === 'back'
            ? $this->tutorial->neighbour($data['step'], -1)
            : $this->tutorial->neighbour($data['step'], 1);

        if ($replay) {
            $request->session()->put('tutorial_replay_step', $next['id'] ?? $data['step']);
        } else {
            $user->forceFill(['tutorial_step' => $next['id'] ?? $data['step']])->save();
        }

        return response()->json([
            'ok' => true,
            'direction' => $direction,
            'step' => $next,
            'url' => $next['url'] ?? null,
            'route' => $next['route_name'] ?? null,
        ]);
    }

    public function complete(Request $request): JsonResponse
    {
        $data = $request->validate([
            'step' => ['required', 'string', 'max:64'],
        ]);

        $user = $request->user();
        $visibleIds = array_column($this->tutorial->steps(), 'id');

        if (! in_array($data['step'], $visibleIds, true)) {
            throw ValidationException::withMessages([
                'step' => 'Langkah tutorial tidak valid.',
            ]);
        }

        $replay = (bool) $request->session()->get('tutorial_replay', false);

        if ($replay) {
            $request->session()->forget(['tutorial_replay', 'tutorial_replay_step']);
        } else {
            $user->forceFill([
                'tutorial_completed_at' => now(),
                'tutorial_step' => null,
            ])->save();
        }

        return response()->json([
            'ok' => true,
            'completed' => true,
            'replay' => $replay,
        ]);
    }

    public function replay(Request $request): RedirectResponse
    {
        $request->session()->put('tutorial_replay', true);
        $request->session()->forget('tutorial_replay_step');

        return redirect()->route('dashboard');
    }

    public function stopReplay(Request $request): RedirectResponse
    {
        $request->session()->forget(['tutorial_replay', 'tutorial_replay_step']);

        return redirect()->back(fallback: route('dashboard'));
    }
}
