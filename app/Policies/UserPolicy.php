<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }

        if ($model->isSuperadmin()) {
            return false;
        }

        return $user->isDirector() || $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        if ($model->isSuperadmin()) {
            return $user->isSuperadmin();
        }

        return $user->isAdmin();
    }

    public function resetPassword(User $user, User $model): bool
    {
        if ($model->isSuperadmin()) {
            return $user->isSuperadmin();
        }

        return $user->isAdmin();
    }

    public function delete(User $user, User $model): bool
    {
        return $user->isSuperadmin() && $model->isSuperadmin() && $user->id !== $model->id;
    }
}
