<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        // Tim keuangan tetap bisa membuka tab keuangan proyek tanpa modul Proyek.
        return $user->hasModule('projects') || in_array($ability, ['viewFinance', 'updateFinance', 'viewDocuments'], true) ? null : false;
    }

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

    /** Invoice dan kwitansi dibuat tim keuangan, jadi mereka ikut melihat daftarnya. */
    public function viewDocuments(User $user, Project $project): bool
    {
        return $user->isFinanceTeam() || ($user->hasModule('projects') && $project->isVisibleTo($user));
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
