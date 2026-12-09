<?php

namespace App\Http\Controllers;

use App\Http\Requests\ToggleFavoriteRequest;
use App\Models\User;
use App\Models\UserFavorite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FavoriteController extends Controller
{
    public function toggle(ToggleFavoriteRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $favorite = $user->favorites()->where('path', $data['path'])->first();

        if ($favorite) {
            $favorite->delete();
            $favorited = false;
        } else {
            if ($user->favorites()->count() >= UserFavorite::LIMIT) {
                throw ValidationException::withMessages([
                    'path' => 'Maksimal '.UserFavorite::LIMIT.' halaman favorit. Hapus salah satu terlebih dahulu.',
                ]);
            }

            $user->favorites()->create([
                'label' => trim($data['label']),
                'path' => $data['path'],
                'icon' => $data['icon'] ?? 'star',
            ]);
            $favorited = true;
        }

        return response()->json([
            'favorited' => $favorited,
            'favorites' => $this->favorites($user),
        ])->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, UserFavorite $favorite): JsonResponse
    {
        abort_unless($favorite->user_id === $request->user()->id, 403);

        $favorite->delete();

        return response()->json([
            'favorites' => $this->favorites($request->user()),
        ])->header('Cache-Control', 'no-store');
    }

    private function favorites(User $user): array
    {
        return $user->favorites()
            ->get()
            ->map(fn (UserFavorite $favorite) => $favorite->toPayload())
            ->all();
    }
}
