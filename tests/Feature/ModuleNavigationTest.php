<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ModuleNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_gates_follow_roles_and_keep_finance_disabled(): void
    {
        $staff = User::factory()->create();
        $director = User::factory()->director()->create();

        foreach (['module.dashboard', 'module.clients', 'module.projects', 'module.archive'] as $gate) {
            $this->assertTrue(Gate::forUser($staff)->allows($gate), $gate);
            $this->assertTrue(Gate::forUser($director)->allows($gate), $gate);
        }

        $this->assertFalse(Gate::forUser($staff)->allows('module.users'));
        $this->assertTrue(Gate::forUser($director)->allows('module.users'));
        $this->assertFalse(Gate::forUser($staff)->allows('module.finance'));
        $this->assertTrue(Gate::forUser($director)->allows('module.finance'));

        $registry = app(ModuleRegistry::class);

        $this->assertArrayHasKey('finance', $registry->all());
        $this->assertArrayNotHasKey('finance', $registry->enabled());
        $this->assertArrayNotHasKey('finance', $registry->accessible($director));
    }

    public function test_dashboard_rail_lists_enabled_modules_only(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-tour="app-rail"', false)
            ->assertSee('data-tour="rail-portal"', false)
            ->assertSee(route('clients.index'))
            ->assertSee(route('archive.index'))
            ->assertDontSee('Keuangan')
            ->assertDontSee('Pengguna');
    }

    public function test_sidebar_is_contextual_for_each_module(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Daftar klien')
            ->assertSee('Follow-up terlambat')
            ->assertDontSee('Daftar proyek');

        $this->actingAs($staff)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Daftar proyek')
            ->assertSee('Kanban lintas proyek')
            ->assertDontSee('Daftar klien');

        $this->actingAs($staff)
            ->get(route('archive.index'))
            ->assertOk()
            ->assertSee('Semua dokumen')
            ->assertSee('Unggah dokumen')
            ->assertDontSee('Daftar proyek');
    }

    public function test_team_calendar_sidebar_item_is_admin_only_and_staff_route_is_forbidden(): void
    {
        $staff = User::factory()->create();
        $director = User::factory()->director()->create();

        $this->actingAs($staff)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertDontSee('data-tour="team-calendar-nav"', false);

        $this->actingAs($director)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('data-tour="team-calendar-nav"', false);

        $this->actingAs($staff)
            ->get(route('team.calendar'))
            ->assertForbidden();
    }

    public function test_finance_remains_a_project_tab_and_not_a_module(): void
    {
        $staff = User::factory()->create();
        $director = User::factory()->director()->create();
        $project = Project::factory()->create();

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Keuangan');

        $this->actingAs($staff)
            ->get(route('projects.finance', $project))
            ->assertForbidden();

        $this->actingAs($director)
            ->get(route('projects.finance', $project))
            ->assertOk();
    }

    public function test_portal_link_is_present_in_the_breadcrumb_and_mobile_drawer(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('title="Kembali ke Portal"', false)
            ->assertSee('data-tour="sidebar-portal"', false)
            ->assertSee(route('portal'));
    }
}
