<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasModule('projects') ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        return $task->project?->isVisibleTo($user) ?? false;
    }

    public function create(User $user, Project $project): bool
    {
        return $project->isVisibleTo($user);
    }

    public function update(User $user, Task $task): bool
    {
        return $task->project?->isVisibleTo($user) ?? false;
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->isAdmin();
    }
}
