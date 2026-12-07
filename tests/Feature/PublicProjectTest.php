<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Milestone;
use App\Models\Project;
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

        $response = $this->get(route('public.projects.show', $project->public_token));

        $response->assertOk();
        $response->assertSee('Website Publik Kopi');
        $response->assertSee('Deskripsi publik proyek.');
        $response->assertSee('Tujuan publik proyek.');
        $response->assertSee('Lingkup publik proyek.');
        $response->assertSee('Tugas publik pertama');
        $response->assertSee('Salsabila Putri');
        $response->assertSee('Milestone publik');
        $response->assertSee('Laporan mingguan');

        // Internal-only data must never reach the public HTML.
        $response->assertDontSee('Nadia Kusuma');
        $response->assertDontSee('Kopi Nusa Internal');
        $response->assertDontSee('081299998888');
        $response->assertDontSee('nadia@internal.test');
        $response->assertDontSee('salsabila@internal.test');
        $response->assertDontSee('CATATAN-INTERNAL-KLIEN');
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
}
