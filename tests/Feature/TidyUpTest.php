<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\WeeklyReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TidyUpTest extends TestCase
{
    use RefreshDatabase;

    private function addEntry(Project $project): FinanceEntry
    {
        return FinanceEntry::create([
            'project_id' => $project->id,
            'finance_category_id' => FinanceCategory::query()->where('type', FinanceEntry::TYPE_KELUAR)->value('id'),
            'type' => FinanceEntry::TYPE_KELUAR,
            'label' => 'Sewa server',
            'nominal' => 500000,
            'entry_date' => today(),
        ]);
    }

    public function test_commission_is_counted_once_per_project(): void
    {
        $client = Client::factory()->referral()->deal()->create(['project_value' => 10000000, 'commission_rate' => 10]);
        $this->assertSame(1000000.0, $client->commissionAmount());

        $first = Project::factory()->create(['client_id' => $client->id, 'nilai_kontrak' => 20000000]);
        $second = Project::factory()->create(['client_id' => $client->id, 'nilai_kontrak' => 30000000]);

        $this->assertSame(2000000.0, $first->referralCommissionAmount());
        $this->assertSame(3000000.0, $second->referralCommissionAmount());
        $this->assertSame(5000000.0, $client->fresh()->commissionAmount());
    }

    public function test_new_project_after_payment_leaves_an_outstanding_commission(): void
    {
        $client = Client::factory()->referral()->deal()->create(['commission_rate' => 10]);
        Project::factory()->create(['client_id' => $client->id, 'nilai_kontrak' => 20000000]);
        $user = User::factory()->finance()->create();

        $this->actingAs($user)
            ->put(route('referrals.update', $client), ['commission_status' => Client::COMMISSION_SUDAH])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $client->fresh()->commissionOutstanding());

        Project::factory()->create(['client_id' => $client->id, 'nilai_kontrak' => 5000000]);
        $this->assertSame(500000, $client->fresh()->commissionOutstanding());

        $this->actingAs($user)
            ->get(route('referrals.index'))
            ->assertOk()
            ->assertSee('Kurang bayar Rp 500.000');
    }

    public function test_task_under_review_appears_in_the_weekly_report(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'status' => Task::STATUS_DITINJAU]);

        $report = app(WeeklyReportService::class)->forWeek($project);

        $this->assertTrue($report['in_progress']->contains($task));
    }

    public function test_project_with_transactions_can_only_be_archived(): void
    {
        $director = User::factory()->director()->create();
        $project = Project::factory()->create(['name' => 'Proyek Berbayar']);
        $entry = $this->addEntry($project);

        $this->actingAs($director)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertModelExists($project);
        $this->assertModelExists($entry);

        $this->actingAs($director)->patch(route('projects.archived.toggle', $project))->assertRedirect();
        $this->assertTrue($project->fresh()->isArchived());

        $this->actingAs($director)->get(route('projects.index', ['q' => 'Berbayar']))
            ->assertOk()->assertDontSee(route('projects.show', $project).'"', false);
        $this->actingAs($director)->get(route('projects.index', ['q' => 'Berbayar', 'arsip' => 1]))
            ->assertOk()->assertSee(route('projects.show', $project).'"', false);

        $this->actingAs($director)->get(route('projects.show', $project))
            ->assertOk()->assertSee('Kembalikan dari arsip')->assertDontSee('Hapus permanen');

        $this->actingAs($director)->patch(route('projects.archived.toggle', $project));
        $this->assertFalse($project->fresh()->isArchived());
    }

    public function test_staff_cannot_archive_projects(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($staff);

        $this->actingAs($staff)->patch(route('projects.archived.toggle', $project))->assertForbidden();
        $this->assertFalse($project->fresh()->isArchived());
    }

    public function test_anyone_can_change_their_own_password(): void
    {
        $user = User::factory()->create(['password' => 'password-lama']);

        $this->actingAs($user)->get(route('profile.show'))->assertOk()->assertSee('Ganti password');

        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'salah-total',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'password-lama',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('password-baru', $user->fresh()->password));
    }

    public function test_deal_is_celebrated_only_when_the_status_changes(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['status' => Client::STATUS_NEGOSIASI]);
        $payload = ['follow_up_date' => today()->toDateString(), 'note' => 'Sepakat mulai minggu depan.', 'status' => Client::STATUS_DEAL];

        $this->actingAs($user)
            ->post(route('clients.follow-ups.store', $client), $payload)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('celebrate', true);

        $this->actingAs($user)
            ->post(route('clients.follow-ups.store', $client), $payload)
            ->assertSessionHas('celebrate', false);
    }
}
