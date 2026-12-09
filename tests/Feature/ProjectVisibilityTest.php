<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\Revision;
use App\Models\Task;
use App\Models\User;
use App\Services\GlobalSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_project_index_only_lists_projects_they_manage_or_follow(): void
    {
        $staff = User::factory()->create();
        $memberProject = Project::factory()->create(['name' => 'Proyek Anggota']);
        $memberProject->members()->attach($staff);
        $managedProject = Project::factory()->create([
            'name' => 'Proyek Dikelola',
            'manager_id' => $staff->id,
        ]);
        $hiddenProject = Project::factory()->create(['name' => 'Proyek Rahasia']);

        $this->actingAs($staff)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee($memberProject->name)
            ->assertSee($managedProject->name)
            ->assertDontSee($hiddenProject->name);

        $director = User::factory()->director()->create();

        $this->actingAs($director)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee($hiddenProject->name);
    }

    public function test_staff_cannot_open_project_pages_outside_their_membership(): void
    {
        $staff = User::factory()->create();
        $hidden = Project::factory()->create();
        $visible = Project::factory()->create();
        $visible->members()->attach($staff);

        $forbiddenRoutes = [
            route('projects.show', $hidden),
            route('projects.kanban', $hidden),
            route('projects.calendar', $hidden),
            route('projects.weekly', $hidden),
            route('projects.report', $hidden),
            route('projects.archive', $hidden),
            route('projects.team', $hidden),
            route('projects.finance', $hidden),
        ];

        foreach ($forbiddenRoutes as $url) {
            $this->actingAs($staff)->get($url)->assertForbidden();
        }

        $this->actingAs($staff)->get(route('projects.show', $visible))->assertOk();
        $this->actingAs($staff)->get(route('projects.team', $visible))->assertOk();
    }

    public function test_staff_cannot_change_tasks_milestones_or_revisions_outside_their_membership(): void
    {
        $staff = User::factory()->create();
        $hidden = Project::factory()->create();
        $hiddenTask = Task::factory()->create(['project_id' => $hidden->id]);
        $hiddenMilestone = Milestone::factory()->create(['project_id' => $hidden->id]);
        $hiddenRevision = Revision::factory()->create(['project_id' => $hidden->id]);

        $this->actingAs($staff)
            ->get(route('tasks.edit', $hiddenTask))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('projects.tasks.store', $hidden), [
                'title' => 'Tugas tidak boleh dibuat',
                'phase' => 'desain',
                'status' => Task::STATUS_BELUM,
            ])
            ->assertForbidden();

        $this->actingAs($staff)
            ->patch(route('tasks.status', $hiddenTask), ['status' => Task::STATUS_DONE])
            ->assertForbidden();

        $this->actingAs($staff)
            ->put(route('tasks.update', $hiddenTask), [
                'title' => 'Judul diubah',
                'phase' => 'desain',
                'status' => Task::STATUS_DONE,
            ])
            ->assertForbidden();

        $this->actingAs($staff)
            ->patch(route('milestones.toggle', $hiddenMilestone))
            ->assertForbidden();

        $this->actingAs($staff)
            ->delete(route('milestones.destroy', $hiddenMilestone))
            ->assertForbidden();

        $this->actingAs($staff)
            ->patch(route('revisions.update', $hiddenRevision), [
                'status' => Revision::STATUS_SELESAI,
            ])
            ->assertForbidden();

        $this->assertSame(Task::STATUS_BELUM, $hiddenTask->fresh()->status);
    }

    public function test_project_manager_can_access_a_project_without_being_a_member(): void
    {
        $manager = User::factory()->create();
        $project = Project::factory()->create(['manager_id' => $manager->id]);

        $this->actingAs($manager)
            ->get(route('projects.show', $project))
            ->assertOk();

        $this->actingAs($manager)
            ->get(route('projects.edit', $project))
            ->assertOk();
    }

    public function test_creating_a_project_attaches_the_staff_creator_as_a_member(): void
    {
        $staff = User::factory()->create();
        $client = Client::factory()->deal()->create();

        $this->actingAs($staff)
            ->post(route('projects.store'), [
                'client_id' => $client->id,
                'name' => 'Proyek Baru Karyawan',
                'status' => Project::STATUS_BERJALAN,
                'start_date' => today()->format('Y-m-d'),
                'deadline' => today()->addMonth()->format('Y-m-d'),
            ])
            ->assertRedirect();

        $project = Project::where('name', 'Proyek Baru Karyawan')->firstOrFail();

        $this->assertDatabaseHas('project_members', [
            'project_id' => $project->id,
            'user_id' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->get(route('projects.show', $project))
            ->assertOk();
    }

    public function test_global_search_hides_data_from_unfollowed_projects(): void
    {
        $staff = User::factory()->create();
        $hidden = Project::factory()->create(['name' => 'Proyek Rahasia']);
        Task::factory()->create(['project_id' => $hidden->id, 'title' => 'Tugas Rahasia']);
        Milestone::factory()->create(['project_id' => $hidden->id, 'title' => 'Milestone Rahasia']);
        Revision::factory()->create(['project_id' => $hidden->id, 'title' => 'Revisi Rahasia']);
        ProjectDocument::create([
            'project_id' => $hidden->id,
            'category' => 'spesifikasi',
            'title' => 'Dokumen Rahasia',
            'path' => 'project-documents/'.$hidden->id.'/rahasia.pdf',
            'original_name' => 'rahasia.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'uploaded_by' => $staff->id,
        ]);

        $search = app(GlobalSearchService::class);
        $keys = collect($search->search('Rahasia', $staff)['groups'])->pluck('key');

        foreach (['projects', 'tasks', 'milestones', 'revisions', 'documents'] as $key) {
            $this->assertFalse($keys->contains($key), $key.' seharusnya tersembunyi.');
        }

        $hidden->members()->attach($staff);
        $keys = collect($search->search('Rahasia', $staff)['groups'])->pluck('key');

        foreach (['projects', 'tasks', 'milestones', 'revisions', 'documents'] as $key) {
            $this->assertTrue($keys->contains($key), $key.' seharusnya terlihat setelah menjadi anggota.');
        }
    }

    public function test_archive_and_cross_project_kanban_only_show_followed_projects(): void
    {
        $staff = User::factory()->create();
        $hidden = Project::factory()->create(['name' => 'Proyek Tersembunyi']);
        Task::factory()->create(['project_id' => $hidden->id, 'title' => 'Tugas Tersembunyi']);
        ProjectDocument::create([
            'project_id' => $hidden->id,
            'category' => 'spesifikasi',
            'title' => 'Dokumen Tersembunyi',
            'path' => 'project-documents/'.$hidden->id.'/tersembunyi.pdf',
            'original_name' => 'tersembunyi.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'uploaded_by' => $staff->id,
        ]);

        $visible = Project::factory()->create(['name' => 'Proyek Terlihat']);
        $visible->members()->attach($staff);
        Task::factory()->create(['project_id' => $visible->id, 'title' => 'Tugas Terlihat']);
        ProjectDocument::create([
            'project_id' => $visible->id,
            'category' => 'spesifikasi',
            'title' => 'Dokumen Terlihat',
            'path' => 'project-documents/'.$visible->id.'/terlihat.pdf',
            'original_name' => 'terlihat.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'uploaded_by' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->get(route('archive.index'))
            ->assertOk()
            ->assertSee('Dokumen Terlihat')
            ->assertDontSee('Dokumen Tersembunyi')
            ->assertDontSee($hidden->name);

        $this->actingAs($staff)
            ->get(route('projects.kanban.all'))
            ->assertOk()
            ->assertSee('Tugas Terlihat')
            ->assertDontSee('Tugas Tersembunyi')
            ->assertDontSee($hidden->name);
    }

    public function test_dashboard_and_rail_ignore_unfollowed_projects(): void
    {
        $staff = User::factory()->create();
        $hidden = Project::factory()->create([
            'name' => 'Tenggat Rahasia',
            'deadline' => today()->addDay(),
        ]);
        Task::factory()->blocked()->create(['project_id' => $hidden->id]);

        $visible = Project::factory()->create([
            'name' => 'Tenggat Terlihat',
            'deadline' => today()->addDays(2),
        ]);
        $visible->members()->attach($staff);
        Task::factory()->blocked()->create(['project_id' => $visible->id]);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($visible->name)
            ->assertDontSee($hidden->name);
    }

    public function test_tutorial_project_target_uses_only_followed_projects(): void
    {
        $staff = User::factory()->tutorialIncomplete()->create([
            'tutorial_step' => 'project-team',
        ]);
        Project::factory()->create(['name' => 'Proyek Pertama Tersembunyi']);
        $visible = Project::factory()->create(['name' => 'Proyek Kedua Terlihat']);
        $visible->members()->attach($staff);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertRedirect(route('projects.team', $visible));
    }
}
