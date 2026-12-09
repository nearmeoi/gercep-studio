<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\WeeklyReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_project_and_add_tasks(): void
    {
        $staff = User::factory()->create();
        $client = Client::factory()->deal()->create();

        $this->actingAs($staff)->post(route('projects.store'), [
            'client_id' => $client->id,
            'name' => 'Website Company Profile',
            'description' => 'Website profil perusahaan.',
            'goal' => 'Meningkatkan kredibilitas.',
            'in_scope' => 'Desain, development, deployment.',
            'out_of_scope' => 'Aplikasi mobile.',
            'start_date' => today()->format('Y-m-d'),
            'deadline' => today()->addMonth()->format('Y-m-d'),
            'status' => Project::STATUS_BERJALAN,
        ])->assertRedirect();

        $project = Project::where('name', 'Website Company Profile')->firstOrFail();

        $this->assertSame($staff->id, $project->created_by);
        $this->assertNotNull($project->public_token);
        $this->assertFalse($project->public_enabled);

        $this->actingAs($staff)->post(route('projects.tasks.store', $project), [
            'title' => 'Membuat wireframe',
            'phase' => 'desain',
            'assignee_id' => $staff->id,
            'status' => Task::STATUS_BELUM,
            'due_date' => today()->addWeek()->format('Y-m-d'),
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'title' => 'Membuat wireframe',
            'phase' => 'desain',
            'assignee_id' => $staff->id,
        ]);
    }

    public function test_deadline_must_not_be_before_start_date(): void
    {
        $staff = User::factory()->create();
        $client = Client::factory()->create();

        $this->actingAs($staff)->post(route('projects.store'), [
            'client_id' => $client->id,
            'name' => 'Proyek Salah Tanggal',
            'start_date' => today()->format('Y-m-d'),
            'deadline' => today()->subDay()->format('Y-m-d'),
            'status' => Project::STATUS_BERJALAN,
        ])->assertSessionHasErrors('deadline');
    }

    public function test_progress_is_calculated_automatically_from_done_tasks(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($staff);

        $first = Task::factory()->create([
            'project_id' => $project->id,
            'status' => Task::STATUS_BELUM,
        ]);
        Task::factory()->create([
            'project_id' => $project->id,
            'status' => Task::STATUS_BERJALAN,
        ]);

        $this->assertSame(0, $project->fresh()->progress_percent);

        $this->actingAs($staff)
            ->from(route('projects.show', $project))
            ->patch(route('tasks.status', $first), ['status' => Task::STATUS_DONE])
            ->assertRedirect();

        $this->assertSame(50, $project->fresh()->progress_percent);
        $this->assertNotNull($first->fresh()->completed_at);

        $this->actingAs($staff)
            ->from(route('projects.show', $project))
            ->patch(route('tasks.status', $first), ['status' => Task::STATUS_BELUM])
            ->assertRedirect();

        $this->assertSame(0, $project->fresh()->progress_percent);
        $this->assertNull($first->fresh()->completed_at);
    }

    public function test_kanban_drag_update_returns_json_status_and_progress(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($staff);

        $task = Task::factory()->create([
            'project_id' => $project->id,
            'status' => Task::STATUS_BELUM,
        ]);
        Task::factory()->create([
            'project_id' => $project->id,
            'status' => Task::STATUS_BERJALAN,
        ]);

        $this->actingAs($staff)
            ->patchJson(route('tasks.status', $task), ['status' => Task::STATUS_DONE])
            ->assertOk()
            ->assertJsonPath('task.status', Task::STATUS_DONE)
            ->assertJsonPath('task.status_label', 'Done')
            ->assertJsonPath('project.task_count', 2)
            ->assertJsonPath('project.done_count', 1)
            ->assertJsonPath('project.progress_percent', 50);

        $this->assertSame(Task::STATUS_DONE, $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);
        $this->assertSame(50, $project->fresh()->progress_percent);
    }

    public function test_task_can_be_edited_and_moved_to_another_phase(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($staff);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'phase' => 'analisis',
        ]);

        $this->actingAs($staff)->put(route('tasks.update', $task), [
            'title' => 'Judul tugas baru',
            'phase' => 'development',
            'assignee_id' => $staff->id,
            'status' => Task::STATUS_BERJALAN,
            'due_date' => today()->addDays(2)->format('Y-m-d'),
        ])->assertRedirect();

        $task->refresh();
        $this->assertSame('Judul tugas baru', $task->title);
        $this->assertSame('development', $task->phase);
        $this->assertSame(Task::STATUS_BERJALAN, $task->status);
    }

    public function test_weekly_report_is_generated_automatically_from_task_status(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($staff);

        $done = Task::factory()->done()->create(['project_id' => $project->id]);
        $inProgress = Task::factory()->create([
            'project_id' => $project->id,
            'status' => Task::STATUS_BERJALAN,
        ]);
        $blocked = Task::factory()->blocked()->create(['project_id' => $project->id]);
        $nextWeek = Task::factory()->create([
            'project_id' => $project->id,
            'status' => Task::STATUS_BELUM,
            'due_date' => today()->startOfWeek()->addWeek()->addDay(),
        ]);

        $report = app(WeeklyReportService::class)->forWeek($project);

        $this->assertCount(1, $report['done']);
        $this->assertTrue($report['done']->contains($done));
        $this->assertTrue($report['in_progress']->contains($inProgress));
        $this->assertTrue($report['blocked']->contains($blocked));
        $this->assertTrue($report['plan']->contains($nextWeek));
        $this->assertFalse($report['plan_is_fallback']);

        $this->actingAs($staff)
            ->get(route('projects.report', ['project' => $project, 'week' => today()->format('Y-m-d')]))
            ->assertOk()
            ->assertSee('Selesai minggu ini')
            ->assertSee('Sedang dikerjakan')
            ->assertSee('Terhambat')
            ->assertSee('Rencana minggu depan')
            ->assertSee($done->title)
            ->assertSee($blocked->title);
    }

    public function test_weekly_report_falls_back_to_upcoming_pending_tasks(): void
    {
        $project = Project::factory()->create();
        $upcoming = Task::factory()->create([
            'project_id' => $project->id,
            'status' => Task::STATUS_BELUM,
            'due_date' => today()->addMonths(2),
        ]);

        $report = app(WeeklyReportService::class)->forWeek($project);

        $this->assertTrue($report['plan_is_fallback']);
        $this->assertTrue($report['plan']->contains($upcoming));
    }

    public function test_weekly_page_shows_done_and_pending_tasks(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($staff);
        $done = Task::factory()->done()->create(['project_id' => $project->id]);
        $pending = Task::factory()->create([
            'project_id' => $project->id,
            'status' => Task::STATUS_BERJALAN,
        ]);

        $this->actingAs($staff)
            ->get(route('projects.weekly', $project))
            ->assertOk()
            ->assertSee('Selesai minggu ini')
            ->assertSee('Belum selesai')
            ->assertSee($done->title)
            ->assertSee($pending->title);
    }

    public function test_public_link_can_be_enabled_disabled_and_regenerated(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($staff);
        $originalToken = $project->public_token;

        Task::factory()->create(['project_id' => $project->id]);

        $this->actingAs($staff)
            ->patch(route('projects.public.toggle', $project))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertFalse($project->fresh()->public_enabled);

        $this->actingAs($staff)
            ->patch(route('projects.final.toggle', $project))
            ->assertRedirect();

        $this->actingAs($staff)
            ->patch(route('projects.public.toggle', $project))
            ->assertRedirect();

        $project->refresh();
        $this->assertTrue($project->public_enabled);
        $this->assertNotNull($project->public_token);

        $this->actingAs($staff)
            ->patch(route('projects.public.toggle', $project))
            ->assertRedirect();

        $this->assertFalse($project->fresh()->public_enabled);

        $this->actingAs($staff)
            ->post(route('projects.public.regenerate', $project))
            ->assertRedirect();

        $this->assertNotSame($originalToken, $project->fresh()->public_token);
    }

    public function test_only_directors_can_delete_projects(): void
    {
        $staff = User::factory()->create();
        $director = User::factory()->director()->create();
        $project = Project::factory()->create();

        $this->actingAs($staff)
            ->delete(route('projects.destroy', $project))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id]);

        $this->actingAs($director)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_project_show_groups_tasks_by_phase(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create(['name' => 'Proyek Fase']);
        $project->members()->attach($staff);
        Task::factory()->create([
            'project_id' => $project->id,
            'title' => 'Tugas analisis',
            'phase' => 'analisis',
        ]);
        Task::factory()->create([
            'project_id' => $project->id,
            'title' => 'Tugas deployment',
            'phase' => 'deployment',
        ]);

        $this->actingAs($staff)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Analisis Kebutuhan')
            ->assertSee('Deployment/Serah Terima')
            ->assertSee('Tugas analisis')
            ->assertSee('Tugas deployment');
    }
}
