<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;

class TutorialService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function steps(): array
    {
        return collect(config('tutorial.steps', []))
            ->map(fn (array $step): array => $step + [
                'url' => route($step['route']),
                'route_name' => $step['route'],
            ])
            ->values()
            ->all();
    }

    public function indexOf(?string $stepId): ?int
    {
        $index = array_search($stepId, array_column($this->steps(), 'id'), true);

        return $index === false ? null : $index;
    }

    /**
     * Langkah di sebelah $stepId, atau null bila sudah di ujung.
     *
     * @return array<string, mixed>|null
     */
    public function neighbour(string $stepId, int $offset): ?array
    {
        $index = $this->indexOf($stepId);

        return $index === null ? null : ($this->steps()[$index + $offset] ?? null);
    }

    /**
     * Tur hanya tampil di Beranda sampai selesai atau dilewati, dan tidak
     * pernah menahan pengguna untuk membuka halaman lain.
     *
     * @return array{steps: array<int, array<string, mixed>>, step: array<string, mixed>, index: int, replay: bool}|null
     */
    public function payloadFor(User $user, Request $request): ?array
    {
        $replay = (bool) $request->session()->get('tutorial_replay', false);

        if (! $request->routeIs('dashboard') || (! $replay && $user->tutorial_completed_at !== null)) {
            return null;
        }

        $steps = $this->steps();

        if ($steps === []) {
            return null;
        }

        $stepId = $replay ? $request->session()->get('tutorial_replay_step') : $user->tutorial_step;
        $index = $this->indexOf($stepId) ?? 0;

        return [
            'steps' => $steps,
            'step' => $steps[$index],
            'index' => $index,
            'replay' => $replay,
        ];
    }
}
