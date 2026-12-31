<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResetUserPasswordRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $actor = auth()->user();
        $visibleUsers = User::query();

        if (! $actor->isSuperadmin()) {
            $visibleUsers->where('role', '!=', User::ROLE_SUPERADMIN);
        }

        $users = (clone $visibleUsers)
            ->orderByRaw("CASE role WHEN 'superadmin' THEN 0 WHEN 'director' THEN 1 WHEN 'finance' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->paginate(12);

        $stats = [
            'total' => (clone $visibleUsers)->count(),
            'superadmins' => $actor->isSuperadmin() ? User::where('role', User::ROLE_SUPERADMIN)->count() : 0,
            'directors' => (clone $visibleUsers)->where('role', User::ROLE_DIRECTOR)->count(),
            'staff' => (clone $visibleUsers)->whereIn('role', [User::ROLE_STAFF, User::ROLE_FINANCE])->count(),
            'inactive' => (clone $visibleUsers)->where('is_active', false)->count(),
        ];

        return view('users.index', compact('users', 'stats'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', [
            'user' => new User([
                'role' => User::ROLE_STAFF,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $user = User::create($request->validated());

        return redirect()->route('users.index')
            ->with('success', "Akun {$user->employee_code} ({$user->name}) berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();
        $actor = $request->user();

        if (! $actor->isSuperadmin() && $data['role'] === User::ROLE_SUPERADMIN) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat menetapkan role Superadmin.',
            ]);
        }

        if ($user->id === $actor->id) {
            if ($data['role'] !== $user->role) {
                throw ValidationException::withMessages([
                    'role' => 'Anda tidak dapat mengubah role akun sendiri.',
                ]);
            }

            if (! $data['is_active']) {
                throw ValidationException::withMessages([
                    'is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.',
                ]);
            }
        }

        if ($user->isDirector() && ($data['role'] !== User::ROLE_DIRECTOR || ! $data['is_active'])) {
            $otherActiveDirectors = User::query()
                ->where('role', User::ROLE_DIRECTOR)
                ->where('is_active', true)
                ->whereKeyNot($user->id)
                ->count();

            if ($otherActiveDirectors === 0) {
                throw ValidationException::withMessages([
                    'role' => 'Minimal harus ada satu akun Direktur/Admin yang aktif.',
                ]);
            }
        }

        if ($user->isSuperadmin() && ($data['role'] !== User::ROLE_SUPERADMIN || ! $data['is_active'])) {
            $otherActiveSuperadmins = User::query()
                ->where('role', User::ROLE_SUPERADMIN)
                ->where('is_active', true)
                ->whereKeyNot($user->id)
                ->count();

            if ($otherActiveSuperadmins === 0) {
                throw ValidationException::withMessages([
                    'role' => 'Minimal harus ada satu akun Superadmin yang aktif.',
                ]);
            }
        }

        $user->fill($data);

        // Pengecualian dibuat untuk peran lama; peran baru mulai dari bawaannya.
        if ($user->isDirty('role')) {
            $user->module_access = null;
        }

        $user->save();

        return redirect()->route('users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $this->authorize('resetPassword', $user);

        $user->forceFill([
            'password' => $request->validated('password'),
            'remember_token' => null,
        ])->save();

        if ($user->id !== $request->user()->id && config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return back()->with('success', "Password {$user->employee_code} berhasil direset.");
    }
}
