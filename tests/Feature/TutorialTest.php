<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Services\TutorialService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TutorialTest extends TestCase
{
    use RefreshDatabase;

    public function test_incomplete_user_gets_a_short_tour_on_the_home_page(): void
    {
        $user = User::factory()->tutorialIncomplete()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tur singkat')
            ->assertSee('Mulai hari dari sini')
            ->assertSee('Lewati')
            ->assertSee('tutorialTour', false)
            ->assertSee('aria-modal="true"', false);

        $this->assertLessThanOrEqual(6, count(app(TutorialService::class)->steps()));
    }

    public function test_tour_never_blocks_other_pages(): void
    {
        $user = User::factory()->tutorialIncomplete()->create();

        $this->actingAs($user)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertDontSee('tutorialTour', false);
    }

    public function test_completed_user_does_not_get_the_tutorial(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('tutorialTour', false)
            ->assertDontSee('Mulai hari dari sini');
    }

    public function test_tutorial_is_absent_from_public_page_and_login(): void
    {
        $project = Project::factory()->create(['public_enabled' => true]);

        $this->get(route('public.projects.show', $project->public_token))
            ->assertOk()
            ->assertDontSee('tutorialTour', false)
            ->assertDontSee('Tur singkat');

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('tutorialTour', false)
            ->assertDontSee('Tur singkat');
    }

    public function test_tour_resumes_from_the_saved_step_and_ignores_unknown_ones(): void
    {
        $user = User::factory()->tutorialIncomplete()->create(['tutorial_step' => 'quick-create']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Langkah 3 dari 5');

        // Langkah dari tur versi lama kembali ke awal.
        $user->forceFill(['tutorial_step' => 'project-team'])->save();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Langkah 1 dari 5');
    }

    public function test_progress_saves_the_next_step(): void
    {
        $user = User::factory()->tutorialIncomplete()->create();

        $this->actingAs($user)
            ->postJson(route('tutorial.progress'), ['step' => 'my-work', 'direction' => 'next'])
            ->assertOk()
            ->assertJsonPath('step.id', 'modules')
            ->assertJsonPath('url', route('dashboard'));

        $this->assertSame('modules', $user->fresh()->tutorial_step);

        $this->actingAs($user)
            ->postJson(route('tutorial.progress'), ['step' => 'modules', 'direction' => 'back'])
            ->assertOk()
            ->assertJsonPath('step.id', 'my-work');
    }

    public function test_tour_can_be_skipped_from_any_step(): void
    {
        $user = User::factory()->tutorialIncomplete()->create();

        $this->actingAs($user)
            ->postJson(route('tutorial.complete'), ['step' => 'my-work'])
            ->assertOk();

        $this->assertNotNull($user->fresh()->tutorial_completed_at);
    }

    public function test_progress_and_complete_reject_unknown_steps(): void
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
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('tutorial_replay', true);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tur singkat')
            ->assertSee('Keluar');

        $this->actingAs($user)
            ->postJson(route('tutorial.complete'), [
                'step' => 'my-work',
            ])
            ->assertOk()
            ->assertSessionMissing('tutorial_replay');

        $user->refresh();

        $this->assertNotNull($user->tutorial_completed_at);
        $this->assertTrue($user->tutorial_completed_at->equalTo($completedAt));

        $this->actingAs($user)->post(route('tutorial.replay'));

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('tutorial.stop'))
            ->assertRedirect(route('dashboard'))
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
            ->assertSee('Ulangi tur singkat')
            ->assertDontSee('Reset tutorial')
            ->assertDontSee('reset-tutorial', false);

        $this->actingAs($director)
            ->post('/users/'.$staff->id.'/reset-tutorial')
            ->assertNotFound();

        $this->assertNotNull($staff->fresh()->tutorial_completed_at);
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

    public function test_every_tour_target_exists_for_each_role(): void
    {
        foreach ([User::factory()->create(), User::factory()->director()->create()] as $user) {
            foreach (app(TutorialService::class)->steps() as $step) {
                foreach (array_filter([$step['target'] ?? null, $step['target_mobile'] ?? null]) as $target) {
                    $this->actingAs($user)
                        ->get($step['url'])
                        ->assertOk()
                        ->assertSee(trim($target, '[]'), false);
                }
            }
        }
    }
}
