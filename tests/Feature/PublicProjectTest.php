<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Revision;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_page_only_exposes_safe_project_data(): void
    {
        $staff = User::factory()->create([
            'name' => 'Salsabila Putri',
            'email' => 'salsabila@internal.test',
        ]);
        $client = Client::factory()->referral()->create([
            'name' => 'Nadia Kusuma',
            'company' => 'Kopi Nusa Internal',
            'whatsapp' => '081299998888',
            'email' => 'nadia@internal.test',
            'needs_notes' => 'CATATAN-INTERNAL-KLIEN',
        ]);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'name' => 'Website Publik Kopi',
            'description' => 'Deskripsi publik proyek.',
            'goal' => 'Tujuan publik proyek.',
            'in_scope' => 'Lingkup publik proyek.',
            'out_of_scope' => 'RAHASIA-OUT-OF-SCOPE',
            'public_enabled' => true,
        ]);

        Task::factory()->create([
            'project_id' => $project->id,
            'title' => 'Tugas publik pertama',
            'phase' => 'desain',
            'assignee_id' => $staff->id,
            'status' => Task::STATUS_BERJALAN,
        ]);
        Milestone::factory()->create([
            'project_id' => $project->id,
            'title' => 'Milestone publik',
        ]);
        Revision::factory()->create([
            'project_id' => $project->id,
            'number' => 1,
            'title' => 'Revisi publik pertama',
            'description' => 'Deskripsi revisi publik.',
            'status' => Revision::STATUS_DIPROSES,
            'response_note' => 'CATATAN-RESPONS-INTERNAL',
        ]);

        $response = $this->get(route('public.projects.show', $project->public_token));

        $response->assertOk();
        $response->assertSee('Website Publik Kopi');
        $response->assertSee('Deskripsi publik proyek.');
        $response->assertSee('Tujuan publik proyek.');
        $response->assertSee('Lingkup publik proyek.');
        $response->assertSee('Tugas publik pertama');
        $response->assertSee('Salsabila Putri');
        $response->assertSee('Milestone publik');
        $response->assertSee('Laporan Mingguan');
        $response->assertSee('Revisi publik pertama');
        $response->assertSee('Diproses');

        // Internal-only data must never reach the public HTML.
        $response->assertDontSee('Nadia Kusuma');
        $response->assertDontSee('Kopi Nusa Internal');
        $response->assertDontSee('081299998888');
        $response->assertDontSee('nadia@internal.test');
        $response->assertDontSee('salsabila@internal.test');
        $response->assertDontSee('CATATAN-INTERNAL-KLIEN');
        $response->assertDontSee('CATATAN-RESPONS-INTERNAL');
        $response->assertDontSee('RAHASIA-OUT-OF-SCOPE');
        $response->assertDontSee('Komisi');
        $response->assertDontSee('commission');
        $response->assertDontSee('project_value');
    }

    public function test_public_page_is_unavailable_when_disabled_or_token_is_invalid(): void
    {
        $project = Project::factory()->create(['public_enabled' => false]);

        $this->get(route('public.projects.show', $project->public_token))
            ->assertNotFound();

        $this->get('/p/'.str_repeat('a', 48))->assertNotFound();
        $this->get('/p/not-a-valid-token')->assertNotFound();
    }

    public function test_disabling_public_link_immediately_blocks_access(): void
    {
        $project = Project::factory()->create(['public_enabled' => true]);
        $token = $project->public_token;

        $this->get(route('public.projects.show', $token))->assertOk();

        $project->update(['public_enabled' => false]);

        $this->get(route('public.projects.show', $token))->assertNotFound();
    }

    public function test_public_page_has_no_login_requirement(): void
    {
        $project = Project::factory()->create(['public_enabled' => true]);

        $this->assertGuest();

        $this->get(route('public.projects.show', $project->public_token))
            ->assertOk()
            ->assertHeader('Cache-Control');
    }

    public function test_public_page_lists_revisions_and_accepts_new_submission(): void
    {
        $project = Project::factory()->create(['public_enabled' => true]);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'title' => 'Tugas terkait revisi',
            'phase' => 'desain',
        ]);
        Revision::factory()->create([
            'project_id' => $project->id,
            'number' => 1,
            'title' => 'Revisi lama',
        ]);

        $this->get(route('public.projects.show', $project->public_token))
            ->assertOk()
            ->assertSee('Revisi')
            ->assertSee('Revisi lama')
            ->assertSee('1 revisi', false);

        $response = $this->post(route('public.projects.revisions.store', $project->public_token), [
            'title' => 'Revisi baru dari klien',
            'description' => 'Mohon sesuaikan warna tombol utama.',
            'related' => 'task:'.$task->id,
        ]);

        $response->assertRedirect(route('public.projects.show', $project->public_token).'#revisi');
        $response->assertSessionHas('revision_success');

        $this->assertDatabaseHas('revisions', [
            'project_id' => $project->id,
            'number' => 2,
            'title' => 'Revisi baru dari klien',
            'phase' => 'desain',
            'task_id' => $task->id,
            'status' => Revision::STATUS_DIAJUKAN,
        ]);

        $revision = Revision::query()->where('title', 'Revisi baru dari klien')->firstOrFail();
        $this->assertNotNull($revision->submitted_at);

        $this->get(route('public.projects.show', $project->public_token))
            ->assertOk()
            ->assertSee('Revisi baru dari klien')
            ->assertSee('Diajukan');
    }

    public function test_public_revision_submission_rejects_task_from_another_project(): void
    {
        $project = Project::factory()->create(['public_enabled' => true]);
        $otherProject = Project::factory()->create();
        $otherTask = Task::factory()->create(['project_id' => $otherProject->id]);

        $this->post(route('public.projects.revisions.store', $project->public_token), [
            'title' => 'Revisi lintas proyek',
            'description' => 'Tidak boleh diterima.',
            'related' => 'task:'.$otherTask->id,
        ])->assertSessionHasErrors('related');

        $this->assertDatabaseCount('revisions', 0);
    }

    public function test_public_revision_submission_is_blocked_when_link_is_disabled(): void
    {
        $project = Project::factory()->create(['public_enabled' => false]);

        $this->post(route('public.projects.revisions.store', $project->public_token), [
            'title' => 'Revisi saat tautan nonaktif',
            'description' => 'Tidak boleh diterima.',
            'related' => '',
        ])->assertNotFound();

        $this->assertDatabaseCount('revisions', 0);
    }

    public function test_public_weekly_report_caps_lists_at_three_items_with_see_all(): void
    {
        $project = Project::factory()->create(['public_enabled' => true]);

        foreach (range(1, 4) as $index) {
            Task::factory()->done()->create([
                'project_id' => $project->id,
                'title' => 'Tugas selesai '.$index,
                'phase' => 'desain',
                'completed_at' => now(),
            ]);
        }

        $response = $this->get(route('public.projects.show', $project->public_token));

        $response->assertOk();
        $response->assertSee('Selesai Minggu Ini');
        $response->assertSee('Tugas selesai 4');
        $response->assertSee('Lihat semua');
        $response->assertSee('x-show="open"', false);
        $response->assertSee('x-cloak', false);
    }

    public function test_public_page_uses_no_dot_bullets_or_dot_status_markers(): void
    {
        $project = Project::factory()->create(['public_enabled' => true]);

        foreach (['belum', 'berjalan', 'done', 'terhambat'] as $status) {
            Task::factory()->create([
                'project_id' => $project->id,
                'title' => 'Tugas status '.$status,
                'status' => $status,
            ]);
        }

        Milestone::factory()->create(['project_id' => $project->id]);
        Revision::factory()->create(['project_id' => $project->id]);

        $response = $this->get(route('public.projects.show', $project->public_token));

        $response->assertOk();
        $response->assertDontSee('•');
        $response->assertDontSee('·', false);
        $response->assertDontSee('badge-dot', false);
        $response->assertDontSee('list-disc', false);
        $response->assertSee('Selesai');
        $response->assertSee('Tertunda');
        $response->assertDontSee('Terhambat');
        $response->assertDontSee('Done');
    }
}
