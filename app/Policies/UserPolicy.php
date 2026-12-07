<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isDirector();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isDirector() || $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $user->isDirector();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isDirector();
    }

    public function resetPassword(User $user, User $model): bool
    {
        return $user->isDirector();
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }
}
