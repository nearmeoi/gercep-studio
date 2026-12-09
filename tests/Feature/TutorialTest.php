<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Services\TutorialService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TutorialTest extends TestCase
{
    use RefreshDatabase;

    public function test_incomplete_user_gets_server_rendered_tutorial_on_portal(): void
    {
        $user = User::factory()->tutorialIncomplete()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('portal'));

        $this->actingAs($user)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('Tutorial Awal')
            ->assertSee('Cari modul dengan cepat')
            ->assertSee('tutorialTour', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('data-tour="portal-search"', false);
    }

    public function test_completed_user_does_not_get_the_tutorial(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('tutorialTour', false)
            ->assertDontSee('Cari modul dengan cepat');
    }

    public function test_tutorial_is_absent_from_public_page_and_login(): void
    {
        $project = Project::factory()->create(['public_enabled' => true]);

        $this->get(route('public.projects.show', $project->public_token))
            ->assertOk()
            ->assertDontSee('tutorialTour', false)
            ->assertDontSee('Tutorial Awal');

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('tutorialTour', false)
            ->assertDontSee('Tutorial Awal');
    }

    public function test_incomplete_user_is_redirected_to_the_saved_step_route(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->tutorialIncomplete()->create([
            'tutorial_step' => 'client-status',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('clients.show', $client));

        $this->actingAs($user)
            ->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('Status pipeline')
            ->assertSee('client-status', false);
    }

    public function test_progress_saves_the_next_step_and_redirect_url(): void
    {
        $user = User::factory()->tutorialIncomplete()->create();

        $this->actingAs($user)
            ->postJson(route('tutorial.progress'), [
                'step' => 'portal-search',
                'direction' => 'next',
            ])
            ->assertOk()
            ->assertJsonPath('step.id', 'portal-grid')
            ->assertJsonPath('url', route('portal'));

        $this->assertSame('portal-grid', $user->fresh()->tutorial_step);

        $this->actingAs($user)
            ->postJson(route('tutorial.progress'), [
                'step' => 'dashboard-followups',
                'direction' => 'next',
            ])
            ->assertOk()
            ->assertJsonPath('step.id', 'client-add')
            ->assertJsonPath('url', route('clients.index'));

        $this->assertSame('client-add', $user->fresh()->tutorial_step);
    }

    public function test_progress_and_complete_reject_steps_outside_the_user_role(): void
    {
        $staff = User::factory()->tutorialIncomplete()->create();

        $this->actingAs($staff)
            ->postJson(route('tutorial.progress'), [
                'step' => 'users',
                'direction' => 'next',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('step');

        $this->actingAs($staff)
            ->postJson(route('tutorial.complete'), [
                'step' => 'finance-summary',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('step');
    }

    public function test_finance_steps_follow_the_module_and_role_gates(): void
    {
        $director = User::factory()->director()->tutorialIncomplete()->create();
        $project = Project::factory()->create();

        $this->actingAs($director)
            ->postJson(route('tutorial.progress'), [
                'step' => 'archive',
                'direction' => 'next',
            ])
            ->assertOk()
            ->assertJsonPath('step.id', 'finance-summary')
            ->assertJsonPath('url', route('finance.index'));

        $directorIds = collect(app(TutorialService::class)->stepsFor($director))->pluck('id');

        $this->assertTrue($directorIds->contains('finance-summary'));
        $this->assertTrue($directorIds->contains('finance-transactions'));
        $this->assertTrue($directorIds->contains('finance-project-tab'));
        $this->assertTrue($directorIds->contains('team-calendar'));
        $this->assertTrue($directorIds->contains('users'));

        $staff = User::factory()->tutorialIncomplete()->create();
        $staffIds = collect(app(TutorialService::class)->stepsFor($staff))->pluck('id');

        $this->assertFalse($staffIds->contains('finance-summary'));
        $this->assertFalse($staffIds->contains('finance-transactions'));
        $this->assertFalse($staffIds->contains('finance-project-tab'));

        $project->members()->attach($staff->id, ['project_role' => 'Anggota']);

        $memberIds = collect(app(TutorialService::class)->stepsFor($staff))->pluck('id');

        $this->assertFalse($memberIds->contains('finance-summary'));
        $this->assertFalse($memberIds->contains('finance-transactions'));
        $this->assertTrue($memberIds->contains('finance-project-tab'));
    }

    public function test_step_configuration_filters_staff_steps(): void
    {
        $staff = User::factory()->tutorialIncomplete()->create();

        $ids = collect(app(TutorialService::class)->stepsFor($staff))->pluck('id');

        $this->assertTrue($ids->contains('closing'));
        $this->assertTrue($ids->contains('kanban-all'));
        $this->assertTrue($ids->contains('archive'));
        $this->assertTrue($ids->contains('rail-portal'));
        $this->assertFalse($ids->contains('app-rail'));
        $this->assertFalse($ids->contains('finance-summary'));
        $this->assertFalse($ids->contains('finance-transactions'));
        $this->assertFalse($ids->contains('finance-project-tab'));
        $this->assertFalse($ids->contains('team-calendar'));
        $this->assertFalse($ids->contains('users'));
    }

    public function test_completion_persists_and_clears_the_current_step(): void
    {
        $user = User::factory()->tutorialIncomplete()->create([
            'tutorial_step' => 'closing',
        ]);

        $this->actingAs($user)
            ->postJson(route('tutorial.complete'), [
                'step' => 'closing',
            ])
            ->assertOk()
            ->assertJsonPath('completed', true);

        $user->refresh();

        $this->assertNotNull($user->tutorial_completed_at);
        $this->assertNull($user->tutorial_step);
    }

    public function test_replay_starts_and_stops_without_changing_completion(): void
    {
        $user = User::factory()->create();
        $completedAt = $user->tutorial_completed_at->copy();

        $this->actingAs($user)
            ->post(route('tutorial.replay'))
            ->assertRedirect(route('portal'))
            ->assertSessionHas('tutorial_replay', true);

        $this->actingAs($user)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('Tutorial Awal')
            ->assertSee('Keluar');

        $this->actingAs($user)
            ->postJson(route('tutorial.complete'), [
                'step' => 'portal-search',
            ])
            ->assertOk()
            ->assertSessionMissing('tutorial_replay');

        $user->refresh();

        $this->assertNotNull($user->tutorial_completed_at);
        $this->assertTrue($user->tutorial_completed_at->equalTo($completedAt));

        $this->actingAs($user)->post(route('tutorial.replay'));

        $this->actingAs($user)
            ->from(route('portal'))
            ->post(route('tutorial.stop'))
            ->assertRedirect(route('portal'))
            ->assertSessionMissing('tutorial_replay')
            ->assertSessionMissing('tutorial_replay_step');

        $this->assertTrue($user->fresh()->tutorial_completed_at->equalTo($completedAt));
    }

    public function test_tutorial_reset_is_self_service_only(): void
    {
        $director = User::factory()->director()->create();
        $staff = User::factory()->create();

        $this->actingAs($director)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Ulangi tutorial')
            ->assertDontSee('Reset tutorial')
            ->assertDontSee('reset-tutorial', false);

        $this->actingAs($director)
            ->post('/users/'.$staff->id.'/reset-tutorial')
            ->assertNotFound();

        $this->assertNotNull($staff->fresh()->tutorial_completed_at);
    }

    public function test_missing_project_target_falls_back_without_blocking_the_tour(): void
    {
        $user = User::factory()->tutorialIncomplete()->create([
            'tutorial_step' => 'project-team',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('projects.index'));

        $this->actingAs($user)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Tim proyek')
            ->assertSee('Tambahkan data pertama untuk melihat bagian ini.');
    }

    public function test_demo_accounts_start_with_the_tutorial_incomplete(): void
    {
        $this->seed(DemoSeeder::class);

        foreach (['SUP-001', 'DIR-001', 'KRY-001', 'KRY-002'] as $code) {
            $user = User::where('employee_code', $code)->firstOrFail();

            $this->assertNull($user->tutorial_completed_at);
            $this->assertNull($user->tutorial_step);
        }
    }

    public function test_every_visible_tutorial_target_exists_for_each_role(): void
    {
        $project = Project::factory()->create();
        Client::factory()->deal()->create();
        $staff = User::factory()->create();
        $project->members()->attach($staff->id, ['project_role' => 'Anggota']);

        foreach ([$staff, User::factory()->director()->create()] as $user) {
            foreach (app(TutorialService::class)->stepsFor($user) as $step) {
                if (empty($step['target']) || empty($step['url'])) {
                    continue;
                }

                $target = str_replace(['[', ']'], '', $step['target']);

                $this->actingAs($user)
                    ->get($step['url'])
                    ->assertOk()
                    ->assertSee($target, false);
            }
        }
    }
}
