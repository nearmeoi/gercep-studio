<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CrossProjectKanbanTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_project_kanban_lists_tasks_from_multiple_projects(): void
    {
        $staff = User::factory()->create();
        $first = Project::factory()->create();
        $second = Project::factory()->create();
        $first->members()->attach($staff);
        $second->members()->attach($staff);

        Task::factory()->create([
            'project_id' => $first->id,
            'title' => 'Tugas dari proyek pertama',
        ]);
        Task::factory()->create([
            'project_id' => $second->id,
            'title' => 'Tugas dari proyek kedua',
        ]);

        $this->actingAs($staff)
            ->get(route('projects.kanban.all'))
            ->assertOk()
            ->assertSee('Kanban lintas proyek')
            ->assertSee('data-kanban-board', false)
            ->assertSee('Tugas dari proyek pertama')
            ->assertSee('Tugas dari proyek kedua')
            ->assertSee('2 tugas di papan ini');
    }

    public function test_cross_project_kanban_filters_by_assignee_and_project(): void
    {
        $staff = User::factory()->create();
        $other = User::factory()->create();
        $first = Project::factory()->create();
        $second = Project::factory()->create();
        $first->members()->attach($staff);
        $second->members()->attach($staff);

        Task::factory()->create([
            'project_id' => $first->id,
            'title' => 'Tugas milik saya',
            'assignee_id' => $staff->id,
        ]);
        Task::factory()->create([
            'project_id' => $second->id,
            'title' => 'Tugas orang lain',
            'assignee_id' => $other->id,
        ]);

        $this->actingAs($staff)
            ->get(route('projects.kanban.all', ['mine' => 1]))
            ->assertOk()
            ->assertSee('Tugas milik saya')
            ->assertDontSee('Tugas orang lain');

        $this->actingAs($staff)
            ->get(route('projects.kanban.all', ['project_id' => $first->id]))
            ->assertOk()
            ->assertSee('Tugas milik saya')
            ->assertDontSee('Tugas orang lain');
    }

    public function test_status_update_from_the_cross_project_board_changes_the_origin_project(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($staff);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'status' => Task::STATUS_BELUM,
        ]);

        $this->actingAs($staff)
            ->patchJson(route('tasks.status', $task), ['status' => Task::STATUS_DONE])
            ->assertOk()
            ->assertJsonPath('task.status', Task::STATUS_DONE)
            ->assertJsonPath('project.progress_percent', 100);

        $this->assertSame(Task::STATUS_DONE, $task->fresh()->status);
        $this->assertSame(100, $project->fresh()->progress_percent);
    }

    public function test_status_update_is_denied_when_task_policy_rejects_it(): void
    {
        $staff = User::factory()->create();
        $task = Task::factory()->create();

        Gate::before(fn (User $user, string $ability): ?bool => $ability === 'update' ? false : null);

        $this->actingAs($staff)
            ->patchJson(route('tasks.status', $task), ['status' => Task::STATUS_DONE])
            ->assertForbidden();

        $this->assertSame(Task::STATUS_BELUM, $task->fresh()->status);
    }

    public function test_per_project_kanban_uses_the_shared_board_component(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($staff);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'title' => 'Tugas papan proyek',
        ]);

        $this->actingAs($staff)
            ->get(route('projects.kanban', $project))
            ->assertOk()
            ->assertSee('data-kanban-board', false)
            ->assertSee('data-kanban-scope="project"', false)
            ->assertSee('Tugas papan proyek')
            ->assertSee(route('tasks.status', $task));

        $this->actingAs($staff)
            ->patchJson(route('tasks.status', $task), ['status' => Task::STATUS_BERJALAN])
            ->assertOk()
            ->assertJsonPath('task.status', Task::STATUS_BERJALAN);

        $this->assertSame(Task::STATUS_BERJALAN, $task->fresh()->status);
    }
}
