<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureModuleAccess;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Services\GlobalSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        'sales' => ['clients.index', 'quotes.index'],
        'relations' => ['relations.index'],
        'projects' => ['projects.index', 'projects.kanban.all', 'archive.index'],
        'finance' => ['finance.index', 'finance.transactions.index', 'finance.invoices.index'],
        'attendance' => ['attendances.index', 'leaves.index'],
        'assets' => ['assets.index'],
        'contracts' => ['contracts.index'],
        'executive' => ['executive'],
    ];

    private function withAccess(array $access, string $role = User::ROLE_STAFF): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->forceFill(['module_access' => $access])->save();

        return $user;
    }

    public function test_every_internal_route_is_guarded_by_an_access_rule(): void
    {
        $internal = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('auth', $route->gatherMiddleware(), true));

        $this->assertGreaterThan(50, $internal->count());

        foreach ($internal as $route) {
            // Bukan halaman modul: hasil pencarian disaring sendiri, favorit hanya menyimpan pintasan.
            if (in_array($route->getName(), ['logout', 'search', 'favorites.toggle', 'favorites.destroy'], true)) {
                continue;
            }

            $this->assertContains(EnsureModuleAccess::class, $route->gatherMiddleware(), $route->uri());
            $this->assertNotNull(EnsureModuleAccess::ruleFor((string) $route->getName()), "Rute {$route->uri()} belum punya aturan di config/access.php");
        }
    }

    public function test_each_module_can_be_opened_and_closed_per_person(): void
    {
        $this->assertSame(array_keys(config('access.modules')), array_keys(self::PAGES));

        foreach (self::PAGES as $module => $routes) {
            $open = $this->withAccess([$module => true]);
            $closed = $this->withAccess([$module => false]);

            foreach ($routes as $route) {
                $this->actingAs($open)->get(route($route))->assertOk();
                $this->actingAs($closed)->get(route($route))->assertForbidden();
            }

            // Akun dengan modul tertutup tetap bisa memakai halaman umum.
            $this->get(route('portal'))->assertOk();
            $this->get(route('dashboard'))->assertOk();
        }
    }

    public function test_someone_without_any_module_still_has_a_working_home(): void
    {
        $user = $this->withAccess(array_fill_keys(array_keys(self::PAGES), false));

        $this->actingAs($user)->get(route('portal'))->assertOk()
            ->assertSee('data-tile="home"', false)
            ->assertDontSee('data-tile="sales"', false)
            ->assertDontSee('data-tile="projects"', false);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-tour="my-work"', false);
        $this->get(route('profile.show'))->assertOk();
    }

    public function test_director_changes_access_and_it_applies_immediately(): void
    {
        $director = User::factory()->director()->create();
        $staff = User::factory()->create();

        $this->actingAs($director)->get(route('access.index'))->assertOk()->assertSee($staff->name);

        $this->patchJson(route('access.update', $staff), ['module' => 'finance', 'allowed' => 1])
            ->assertOk()->assertJson(['customized' => true]);
        $this->assertSame(['finance' => true], $staff->refresh()->module_access);
        $this->actingAs($staff)->get(route('finance.index'))->assertOk();

        $this->actingAs($director)->patch(route('access.update', $staff), ['module' => 'finance', 'allowed' => 0])
            ->assertRedirect(route('access.index'));
        $this->assertNull($staff->refresh()->module_access);
        $this->actingAs($staff)->get(route('finance.index'))->assertForbidden();
    }

    public function test_access_can_be_reset_and_role_change_clears_it(): void
    {
        $director = User::factory()->director()->create();
        $user = $this->withAccess(['sales' => false]);

        $this->actingAs($director)->deleteJson(route('access.reset', $user))->assertOk()->assertJson(['customized' => false]);
        $this->assertTrue($user->refresh()->hasModule('sales'));

        $user->forceFill(['module_access' => ['executive' => true]])->save();
        $this->put(route('users.update', $user), [
            'employee_code' => $user->employee_code, 'name' => $user->name, 'email' => $user->email,
            'role' => User::ROLE_FINANCE, 'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertNull($user->refresh()->module_access);
        $this->assertTrue($user->hasModule('finance'));
    }

    public function test_only_admins_manage_access_and_admins_cannot_be_locked_out(): void
    {
        $director = User::factory()->director()->create();
        $superadmin = User::factory()->superadmin()->create();
        $staff = User::factory()->create();

        foreach ([$staff, User::factory()->finance()->create()] as $user) {
            $this->actingAs($user)->get(route('access.index'))->assertForbidden();
            $this->patchJson(route('access.update', $user), ['module' => 'finance', 'allowed' => 1])->assertForbidden();
            $this->deleteJson(route('access.reset', $user))->assertForbidden();
        }

        $this->actingAs($director)->patchJson(route('access.update', $director), ['module' => 'finance', 'allowed' => 0])->assertStatus(422);
        $this->patchJson(route('access.update', $superadmin), ['module' => 'finance', 'allowed' => 0])->assertForbidden();
        $this->patchJson(route('access.update', $staff), ['module' => 'tidak-ada', 'allowed' => 1])->assertStatus(422);

        $director->forceFill(['module_access' => ['finance' => false]])->save();
        $this->assertTrue($director->refresh()->hasModule('finance'));
    }

    public function test_module_access_cannot_be_set_through_other_forms(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->put(route('profile.password'), ['current_password' => 'password', 'password' => 'password-baru', 'password_confirmation' => 'password-baru', 'module_access' => ['finance' => true]]);

        $this->assertNull($staff->refresh()->module_access);
    }

    public function test_director_dashboard_shows_money_only_with_finance_access(): void
    {
        Project::factory()->create(['name' => 'Situs Toko Kain', 'status' => Project::STATUS_BERJALAN]);

        $this->actingAs(User::factory()->director()->create())->get(route('executive'))->assertOk()
            ->assertSee('Situs Toko Kain')->assertSee('Uang di rekening')->assertSee('Uang masuk dan keluar');

        $this->actingAs(User::factory()->create())->get(route('executive'))->assertForbidden();

        $response = $this->actingAs($this->withAccess(['executive' => true]))->get(route('executive'))->assertOk()
            ->assertSee('Situs Toko Kain')->assertDontSee('Uang di rekening');
        preg_match('/<main.*<\/main>/s', $response->getContent(), $main);
        $this->assertNotEmpty($main);
        $this->assertStringNotContainsString('Rp', $main[0]);
    }

    public function test_search_and_attention_skip_closed_modules(): void
    {
        Client::factory()->create(['name' => 'Klien Rahasia', 'next_follow_up_date' => today()->subDays(2)]);
        $closed = $this->withAccess(['sales' => false]);
        $search = app(GlobalSearchService::class);

        $this->assertStringContainsString('Klien Rahasia', json_encode($search->search('Klien Rahasia', User::factory()->create())));
        $this->assertStringNotContainsString('\/clients', json_encode($search->search('Klien Rahasia', $closed)));

        $this->actingAs($closed)->get(route('dashboard'))->assertOk()->assertDontSee('Klien Rahasia');
        $this->get(route('portal'))->assertOk()->assertDontSee('follow-up terlambat');
    }

    public function test_closing_projects_also_closes_project_pages_for_members(): void
    {
        $member = $this->withAccess(['projects' => false]);
        $project = Project::factory()->create(['manager_id' => $member->id]);

        $this->actingAs($member)->get(route('projects.show', $project))->assertForbidden();
        $this->get(route('projects.finance', $project))->assertForbidden();
    }
}
