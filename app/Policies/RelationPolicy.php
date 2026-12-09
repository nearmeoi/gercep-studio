<?php

namespace App\Policies;

use App\Models\Relation;
use App\Models\User;

class RelationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Relation $relation): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Relation $relation): bool
    {
        return true;
    }

    public function delete(User $user, Relation $relation): bool
    {
        return $user->isAdmin();
    }
}
