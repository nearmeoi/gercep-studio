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

    public function test_module_gates_follow_roles_and_enable_finance_for_the_finance_team(): void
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
        $this->assertArrayHasKey('finance', $registry->enabled());
        $this->assertArrayHasKey('finance', $registry->accessible($director));
        $this->assertArrayNotHasKey('finance', $registry->accessible($staff));
    }

    public function test_rail_links_to_every_module_the_role_can_open(): void
    {
        $staff = User::factory()->create();
        $director = User::factory()->director()->create();

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-tour="rail-modules"', false)
            ->assertSee('aria-label="Modul Beranda"', false)
            ->assertSee('aria-label="Modul Penjualan"', false)
            ->assertSee('aria-label="Modul Proyek"', false)
            ->assertSee('aria-label="Notifikasi"', false)
            ->assertSee('aria-label="Kalender"', false)
            ->assertSee('aria-label="Pengaturan"', false)
            ->assertSee('aria-label="Bantuan"', false)
            ->assertDontSee('aria-label="Modul Keuangan"', false)
            ->assertSee('aria-label="Modul Perusahaan"', false);

        $this->get(route('attendances.index'))
            ->assertOk()
            ->assertSee('Inventaris')
            ->assertDontSee(route('users.index'), false)
            ->assertDontSee(route('contracts.index'), false);

        $this->actingAs($director)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Modul Keuangan"', false)
            ->assertSee('aria-label="Modul Perusahaan"', false);
    }

    public function test_page_carries_the_accent_of_its_module(): void
    {
        $director = User::factory()->director()->create();

        foreach (['dashboard' => 'home', 'relations.index' => 'sales', 'archive.index' => 'projects', 'finance.index' => 'finance', 'users.index' => 'company'] as $route => $module) {
            $this->actingAs($director)
                ->get(route($route))
                ->assertOk()
                ->assertSee('<body
    class="min-h-screen bg-canvas"
    data-module="'.$module.'"', false);
        }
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
            ->assertSee('Papan tugas')
            ->assertDontSee('Daftar klien');

        $this->actingAs($staff)
            ->get(route('archive.index'))
            ->assertOk()
            ->assertSee('Unggah dokumen')
            ->assertSee('Papan tugas')
            ->assertDontSee('Daftar klien');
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

    public function test_finance_module_is_limited_to_finance_team_while_project_tab_allows_members(): void
    {
        $staff = User::factory()->create();
        $colleague = User::factory()->create();
        $director = User::factory()->director()->create();
        $project = Project::factory()->create();

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Keuangan');

        $this->actingAs($staff)
            ->get(route('finance.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('projects.finance', $project))
            ->assertForbidden();

        $project->members()->attach($staff->id, ['project_role' => 'Anggota']);

        $this->actingAs($staff)
            ->get(route('projects.finance', $project))
            ->assertOk()
            ->assertSee('Baca saja')
            ->assertDontSee('Tambah transaksi proyek');

        $this->actingAs($staff)
            ->get(route('finance.transactions.index'))
            ->assertForbidden();

        $this->actingAs($director)
            ->get(route('finance.index'))
            ->assertOk()
            ->assertSee('Ringkasan keuangan');

        $this->actingAs($director)
            ->get(route('projects.finance', $project))
            ->assertOk()
            ->assertSee('Tambah transaksi proyek');

        $this->actingAs($colleague)
            ->get(route('projects.finance', $project))
            ->assertForbidden();
    }

    public function test_finance_sidebar_is_contextual_and_finance_team_only(): void
    {
        $director = User::factory()->director()->create();

        $this->actingAs($director)
            ->get(route('finance.index'))
            ->assertOk()
            ->assertSee('Transaksi')
            ->assertSee('Per proyek')
            ->assertSee('Cadangan')
            ->assertSee('Kategori')
            ->assertDontSee('Daftar proyek');
    }

    public function test_home_link_is_present_in_the_breadcrumb_and_modules_in_the_mobile_drawer(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('title="Kembali ke Beranda"', false)
            ->assertSee('data-tour="mobile-modules"', false);
    }
}
