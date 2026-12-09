<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        return $project->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Project $project): bool
    {
        return $project->isVisibleTo($user);
    }

    public function managePublicLink(User $user, Project $project): bool
    {
        return $project->isVisibleTo($user);
    }

    public function viewFinance(User $user, Project $project): bool
    {
        return $user->isFinanceTeam() || $project->isFinanceMember($user);
    }

    public function updateFinance(User $user, Project $project): bool
    {
        return $user->isFinanceTeam();
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->isAdmin();
    }
}
