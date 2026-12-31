<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\Revision;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('portal'))->assertRedirect(route('login'));
    }

    public function test_portal_shows_a_door_to_each_open_module(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Dewi Lestari']))
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('Halo, Dewi.')
            ->assertSeeInOrder(['data-tile="home"', 'data-tile="sales"', 'data-tile="projects"', 'data-tile="company"'], false)
            ->assertDontSee('data-tile="finance"', false)
            ->assertDontSee('data-tile="executive"', false);

        $this->actingAs(User::factory()->director()->create())
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('data-tile="finance"', false)
            ->assertSee('data-tile="executive"', false);
    }

    public function test_home_lists_only_my_open_tasks_from_active_projects(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $archived = Project::factory()->create();
        $archived->forceFill(['archived_at' => now()])->save();
        $project->members()->attach($staff);
        $archived->members()->attach($staff);

        Task::factory()->create(['project_id' => $project->id, 'assignee_id' => $staff->id, 'title' => 'Tugas milik saya']);
        Task::factory()->create(['project_id' => $project->id, 'title' => 'Tugas orang lain']);
        Task::factory()->done()->create(['project_id' => $project->id, 'assignee_id' => $staff->id, 'title' => 'Tugas sudah beres']);
        Task::factory()->create(['project_id' => $archived->id, 'assignee_id' => $staff->id, 'title' => 'Tugas proyek arsip']);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pekerjaan saya')
            ->assertSee('Tugas milik saya')
            ->assertDontSee('Tugas orang lain')
            ->assertDontSee('Tugas sudah beres')
            ->assertDontSee('Tugas proyek arsip');
    }

    public function test_new_client_revision_needs_attention_for_people_who_can_see_the_project(): void
    {
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($member);
        $revision = Revision::factory()->create(['project_id' => $project->id, 'title' => 'Ganti warna banner']);

        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ganti warna banner')
            ->assertSee('aria-label="Notifikasi, 1 perlu ditindaklanjuti"', false);

        $this->actingAs($outsider)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Ganti warna banner');

        $revision->update(['status' => Revision::STATUS_DIPROSES]);

        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Ganti warna banner');
    }

    public function test_overdue_follow_up_needs_attention(): void
    {
        Client::factory()->create(['name' => 'Klien Terlambat', 'next_follow_up_date' => today()->subDays(3)]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Klien Terlambat')
            ->assertSee('Follow-up terlambat 3 hari');
    }
}
