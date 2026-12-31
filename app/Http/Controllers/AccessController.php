<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccessController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        return view('users.access', [
            'modules' => config('access.modules'),
            'users' => User::query()
                ->active()
                ->when(! $request->user()->isSuperadmin(), fn ($query) => $query->where('role', '!=', User::ROLE_SUPERADMIN))
                ->orderByRaw("CASE role WHEN 'staff' THEN 0 WHEN 'finance' THEN 1 WHEN 'director' THEN 2 ELSE 3 END")
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $user);
        abort_if($user->isAdmin(), 422, 'Superadmin dan Direktur selalu punya akses penuh.');

        $data = $request->validate([
            'module' => ['required', Rule::in(array_keys(config('access.modules')))],
            'allowed' => ['required', 'boolean'],
        ]);

        $user->setModuleAccess($data['module'], (bool) $data['allowed']);
        $user->save();

        return $this->saved($request, $user, config("access.modules.{$data['module']}.label").($data['allowed'] ? ' dibuka' : ' ditutup')." untuk {$user->name}.");
    }

    public function reset(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $user);

        $user->forceFill(['module_access' => null])->save();

        return $this->saved($request, $user, "Akses {$user->name} kembali ke bawaan {$user->role_label}.");
    }

    private function saved(Request $request, User $user, string $message): JsonResponse|RedirectResponse
    {
        Log::info('Hak akses diubah.', ['oleh' => $request->user()->id, 'akun' => $user->id, 'akses' => $user->module_access]);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'customized' => $user->hasCustomAccess()])
            : redirect()->route('access.index')->with('success', $message);
    }
}
