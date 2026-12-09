<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\Revision;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_search_requires_authentication(): void
    {
        $this->getJson(route('search'))->assertUnauthorized();
    }

    public function test_empty_query_returns_the_role_aware_menu_index(): void
    {
        $staff = User::factory()->create();

        $response = $this->actingAs($staff)->getJson(route('search'))->assertOk();

        $response->assertJsonPath('groups.0.key', 'menu');
        $response->assertJsonPath('groups.0.label', 'Menu & fungsi');

        $labels = collect($response->json('groups.0.items'))->pluck('label');

        $this->assertTrue($labels->contains('Dashboard'));
        $this->assertTrue($labels->contains('Klien baru'));
        $this->assertTrue($labels->contains('Proyek baru'));
        $this->assertFalse($labels->contains('Pengguna'));
        $this->assertFalse($labels->contains('Kalender Tim'));
        $this->assertFalse($labels->contains('Keuangan'));
    }

    public function test_finance_module_is_part_of_the_menu_index_for_the_finance_team(): void
    {
        $director = User::factory()->director()->create();

        $response = $this->actingAs($director)->getJson(route('search'))->assertOk();

        $items = collect($response->json('groups.0.items'));

        $this->assertTrue($items->contains(fn (array $item): bool => $item['label'] === 'Keuangan'));
        $this->assertTrue($items->contains(fn (array $item): bool => str_contains($item['url'], '/keuangan')));
        $this->assertTrue($items->contains(fn (array $item): bool => $item['label'] === 'Kanban lintas proyek'));
        $this->assertTrue($items->contains(fn (array $item): bool => $item['label'] === 'Unggah dokumen'));
    }

    public function test_admin_can_find_projects_clients_tasks_milestones_revisions_and_people(): void
    {
        $admin = User::factory()->director()->create(['name' => 'Sari Nusantara']);
        $client = Client::factory()->create([
            'name' => 'Budi Santoso',
            'company' => 'Nusantara Digital',
        ]);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'name' => 'Website Nusantara',
        ]);
        Task::factory()->create([
            'project_id' => $project->id,
            'title' => 'Desain halaman Nusantara',
            'assignee_id' => $admin->id,
        ]);
        Milestone::factory()->create([
            'project_id' => $project->id,
            'title' => 'Peluncuran Nusantara',
        ]);
        Revision::factory()->create([
            'project_id' => $project->id,
            'title' => 'Revisi Nusantara',
        ]);
        ProjectDocument::create([
            'project_id' => $project->id,
            'category' => 'spesifikasi',
            'title' => 'Spesifikasi Nusantara',
            'path' => 'project-documents/'.$project->id.'/spesifikasi.pdf',
            'original_name' => 'spesifikasi-nusantara.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'uploaded_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('search', ['q' => 'Nusantara']))
            ->assertOk();

        $groups = collect($response->json('groups'))->keyBy('key');

        $this->assertTrue($groups->has('projects'));
        $this->assertTrue($groups->has('clients'));
        $this->assertTrue($groups->has('tasks'));
        $this->assertTrue($groups->has('milestones'));
        $this->assertTrue($groups->has('revisions'));
        $this->assertTrue($groups->has('documents'));
        $this->assertTrue($groups->has('users'));

        $this->assertSame('Website Nusantara', $groups['projects']['items'][0]['label']);
        $this->assertSame('Budi Santoso', $groups['clients']['items'][0]['label']);
        $this->assertSame('Desain halaman Nusantara', $groups['tasks']['items'][0]['label']);
        $this->assertSame('Peluncuran Nusantara', $groups['milestones']['items'][0]['label']);
        $this->assertSame('Revisi Nusantara', $groups['revisions']['items'][0]['label']);
        $this->assertSame('Spesifikasi Nusantara', $groups['documents']['items'][0]['label']);
        $this->assertSame('Sari Nusantara', $groups['users']['items'][0]['label']);
    }

    public function test_staff_cannot_find_user_management_results_or_menus(): void
    {
        $staff = User::factory()->create(['name' => 'Karyawan Biasa']);
        User::factory()->director()->create(['name' => 'Sari Rahasia']);

        $response = $this->actingAs($staff)
            ->getJson(route('search', ['q' => 'Sari Rahasia']))
            ->assertOk();

        $groups = collect($response->json('groups'));

        $this->assertFalse($groups->contains(fn (array $group) => $group['key'] === 'users'));
        $this->assertFalse($groups->contains(fn (array $group) => $group['key'] === 'menu'));
    }

    public function test_user_search_matches_role_labels(): void
    {
        $director = User::factory()->director()->create(['name' => 'Sari Nusantara']);

        $response = $this->actingAs($director)
            ->getJson(route('search', ['q' => 'direktur']))
            ->assertOk();

        $users = collect($response->json('groups'))->firstWhere('key', 'users');

        $this->assertNotNull($users);
        $this->assertSame('Sari Nusantara', $users['items'][0]['label']);
    }

    public function test_director_cannot_find_superadmin_accounts(): void
    {
        $director = User::factory()->director()->create();
        User::factory()->superadmin()->create(['name' => 'Raka Pratama']);

        $response = $this->actingAs($director)
            ->getJson(route('search', ['q' => 'Raka Pratama']))
            ->assertOk();

        $groups = collect($response->json('groups'));

        $this->assertFalse($groups->contains(fn (array $group) => $group['key'] === 'users'));
    }

    public function test_menu_search_matches_actions_and_admin_pages(): void
    {
        $director = User::factory()->director()->create();

        $response = $this->actingAs($director)
            ->getJson(route('search', ['q' => 'kalender']))
            ->assertOk();

        $menu = collect($response->json('groups'))->firstWhere('key', 'menu');

        $this->assertNotNull($menu);
        $this->assertSame('Kalender Tim', $menu['items'][0]['label']);
        $this->assertSame(route('team.calendar'), $menu['items'][0]['url']);
    }

    public function test_unknown_keyword_returns_no_groups(): void
    {
        $staff = User::factory()->create();

        $response = $this->actingAs($staff)
            ->getJson(route('search', ['q' => 'zzz-tidak-ada-zzz']))
            ->assertOk();

        $response->assertJsonPath('total', 0);
        $response->assertJsonCount(0, 'groups');
    }
}
