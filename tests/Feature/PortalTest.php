<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_portal(): void
    {
        $this->get(route('portal'))->assertRedirect(route('login'));
    }

    public function test_portal_shows_the_module_grid_without_rail_or_sidebar(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('Selamat datang, '.$staff->name)
            ->assertSee('Modul kerja')
            ->assertSee('data-tour="portal-grid"', false)
            ->assertSee('Klien')
            ->assertSee('Proyek')
            ->assertSee('Arsip')
            ->assertDontSee('Keuangan')
            ->assertDontSee('Pengguna')
            ->assertDontSee('data-tour="app-rail"', false)
            ->assertDontSee('data-tour="app-sidebar"', false);
    }

    public function test_portal_grid_is_role_aware_and_shows_finance_to_the_finance_team(): void
    {
        $director = User::factory()->director()->create();

        $this->actingAs($director)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('Pengguna')
            ->assertSee('Keuangan');
    }

    public function test_portal_uses_illustration_assets_for_module_cards(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('images/portal/dashboard.jpg')
            ->assertSee('images/portal/klien.jpg')
            ->assertSee('images/portal/proyek.jpg')
            ->assertSee('images/portal/arsip.jpg')
            ->assertDontSee('images/portal/keuangan.jpg')
            ->assertDontSee('images/portal/pengguna.jpg');

        $director = User::factory()->director()->create();

        $this->actingAs($director)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('images/portal/keuangan.jpg')
            ->assertSee('images/portal/pengguna.jpg');
    }

    public function test_portal_search_filters_module_cards(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('portal', ['q' => 'arsip']))
            ->assertOk()
            ->assertSee('1 modul tersedia')
            ->assertSee('Arsip')
            ->assertDontSee('Kelola proyek, tugas, tim, dan papan Kanban.');
    }

    public function test_portal_favorites_row_only_appears_when_favorites_exist(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('portal'))
            ->assertOk()
            ->assertDontSee('portal-favorites', false);

        $staff->favorites()->create([
            'label' => 'Kanban proyek',
            'path' => '/projects/1/kanban',
            'icon' => 'columns',
        ]);

        $this->actingAs($staff)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('portal-favorites', false)
            ->assertSee('Kanban proyek')
            ->assertSee('/projects/1/kanban');
    }

    public function test_login_landing_is_portal_while_the_dashboard_stays_reachable(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('login'))
            ->assertRedirect(route('portal'));

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-tour="app-rail"', false);
    }

    public function test_portal_counts_only_include_projects_the_staff_member_follows(): void
    {
        $running = Project::factory()->create(['status' => Project::STATUS_BERJALAN]);
        Project::factory()->create(['status' => Project::STATUS_SELESAI]);

        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('0 berjalan');

        $running->members()->attach($staff);

        $this->actingAs($staff)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('1 berjalan');
    }
}
