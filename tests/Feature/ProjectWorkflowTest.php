<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Contract;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();
        $this->director = User::factory()->director()->create();
    }

    private function task(Project $project, array $attributes = []): Task
    {
        return Task::factory()->create($attributes + ['project_id' => $project->id, 'phase' => 'desain', 'status' => Task::STATUS_BELUM]);
    }

    private function outsider(): User
    {
        return User::factory()->create();
    }

    public function test_project_can_be_finished_and_reopened_from_its_page(): void
    {
        $project = Project::factory()->create(['status' => Project::STATUS_BERJALAN]);
        $this->task($project);

        $this->actingAs($this->director)->get(route('projects.show', $project))->assertOk()->assertSee('Tandai selesai')->assertSee('Masih ada 1 tugas');
        $this->patch(route('projects.status', $project), ['status' => 'selesai'])->assertSessionHas('celebrate', true);
        $this->assertSame('selesai', $project->refresh()->status);

        $this->get(route('projects.show', $project))->assertSee('Buka kembali');
        $this->patch(route('projects.status', $project), ['status' => 'berjalan'])->assertSessionHas('celebrate', false);
        $this->patch(route('projects.status', $project), ['status' => 'asal'])->assertSessionHasErrors('status');
        $this->actingAs($this->outsider())->patch(route('projects.status', $project), ['status' => 'selesai'])->assertForbidden();
        $this->assertSame('berjalan', $project->refresh()->status);
    }

    public function test_dragged_tasks_keep_their_order_and_phase(): void
    {
        $project = Project::factory()->create();
        [$a, $b, $c] = [$this->task($project, ['sort_order' => 1]), $this->task($project, ['sort_order' => 2]), $this->task($project, ['sort_order' => 3])];
        $other = $this->task($project, ['sort_order' => 4, 'phase' => 'development']);
        $order = fn (): array => $project->tasks()->pluck('id')->all();

        $this->actingAs($this->director)->postJson(route('projects.tasks.reorder', $project), ['ids' => [$c->id, $a->id, $b->id], 'phase' => 'desain'])->assertOk();
        $this->assertSame([$c->id, $a->id, $b->id, $other->id], $order());

        $this->postJson(route('projects.tasks.reorder', $project), ['ids' => [$a->id, $other->id], 'phase' => 'development'])->assertOk();
        $this->assertSame('development', $a->refresh()->phase);
        $this->assertSame([$c->id, $a->id, $b->id, $other->id], $order());

        $foreign = $this->task(Project::factory()->create());
        $this->postJson(route('projects.tasks.reorder', $project), ['ids' => [$foreign->id]])->assertStatus(422);
        $this->actingAs($this->outsider())->postJson(route('projects.tasks.reorder', $project), ['ids' => [$a->id]])->assertForbidden();
        $this->assertSame('desain', $foreign->refresh()->phase);
    }

    public function test_many_tasks_change_at_once_within_one_project(): void
    {
        $project = Project::factory()->create();
        $tasks = [$this->task($project), $this->task($project)];
        $foreign = $this->task(Project::factory()->create());
        $ids = [$tasks[0]->id, $tasks[1]->id, $foreign->id];
        $member = User::factory()->create();
        $project->members()->attach($member, ['project_role' => 'Anggota']);

        $this->actingAs($member)->post(route('projects.tasks.bulk', $project), ['action' => 'ubah', 'ids' => $ids, 'status' => 'done', 'assignee' => (string) $member->id, 'due_date' => ''])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(['done', $member->id], [$tasks[0]->refresh()->status, $tasks[0]->assignee_id]);
        $this->assertNotNull($tasks[1]->refresh()->completed_at);
        $this->assertSame(100, $project->refresh()->progress_percent);
        $this->assertSame(Task::STATUS_BELUM, $foreign->refresh()->status);

        $this->post(route('projects.tasks.bulk', $project), ['action' => 'ubah', 'ids' => $ids, 'status' => '', 'assignee' => '0'])->assertSessionHas('success');
        $this->assertNull($tasks[0]->refresh()->assignee_id);
        $this->post(route('projects.tasks.bulk', $project), ['action' => 'ubah', 'ids' => $ids])->assertSessionHas('error');
        $this->post(route('projects.tasks.bulk', $project), ['action' => 'hapus', 'ids' => $ids])->assertForbidden();
        $this->actingAs($this->outsider())->post(route('projects.tasks.bulk', $project), ['action' => 'ubah', 'ids' => $ids, 'status' => 'belum'])->assertForbidden();

        $this->actingAs($this->director)->post(route('projects.tasks.bulk', $project), ['action' => 'hapus', 'ids' => $ids])->assertSessionHas('success');
        $this->assertSame([0, 1], [$project->tasks()->count(), Task::query()->count()]);
    }

    public function test_many_projects_change_at_once_but_only_visible_ones(): void
    {
        [$mine, $hidden] = Project::factory()->count(2)->create(['status' => Project::STATUS_BERJALAN]);
        $member = User::factory()->create();
        $mine->members()->attach($member, ['project_role' => 'Anggota']);
        $ids = [$mine->id, $hidden->id];

        $this->actingAs($member)->post(route('projects.bulk'), ['action' => 'status', 'status' => 'selesai', 'ids' => $ids]);
        $this->assertSame(['selesai', 'berjalan'], [$mine->refresh()->status, $hidden->refresh()->status]);
        $this->post(route('projects.bulk'), ['action' => 'arsip', 'ids' => $ids])->assertForbidden();

        $this->actingAs($this->director)->post(route('projects.bulk'), ['action' => 'arsip', 'ids' => $ids])->assertSessionHas('success', '2 proyek diarsipkan.');
        $this->assertTrue($hidden->refresh()->isArchived());
        $this->get(route('projects.index', ['arsip' => 1]))->assertOk()->assertSee('Kembalikan');
        $this->post(route('projects.bulk'), ['action' => 'arsip', 'restore' => '1', 'ids' => $ids])->assertSessionHas('success');
        $this->assertFalse($hidden->refresh()->isArchived());
    }

    public function test_uploading_the_signed_contract_changes_its_status(): void
    {
        Storage::fake();
        Storage::fake('local');
        $contract = Contract::create(['title' => 'Kontrak CV Surya', 'party_type' => 'klien', 'party_name' => 'CV Surya', 'start_date' => today()]);

        $this->actingAs($this->director)->get(route('contracts.show', $contract))->assertOk()->assertSee('Belum ditandatangani')->assertSee('Unggah foto / PDF');
        $this->get(route('contracts.index', ['status' => 'belum_ttd']))->assertSee('Kontrak CV Surya');
        $this->post(route('contracts.sign', $contract), ['signed_file' => UploadedFile::fake()->create('konsep.docx', 10)])->assertSessionHasErrors('signed_file');
        $this->post(route('contracts.sign', $contract), [])->assertSessionHasErrors('signed_file');
        $this->assertFalse($contract->refresh()->isSigned());

        $this->post(route('contracts.sign', $contract), ['signed_file' => UploadedFile::fake()->create('ttd.jpg', 50, 'image/jpeg')])->assertRedirect(route('contracts.show', $contract));
        $this->assertTrue($contract->refresh()->isSigned());
        $this->get(route('contracts.show', $contract))->assertSee('Sudah ditandatangani');
        $this->get(route('contracts.index', ['status' => 'belum_ttd']))->assertDontSee('Kontrak CV Surya');
        $this->get(route('contracts.file', $contract))->assertOk();
        $this->actingAs($this->outsider())->post(route('contracts.sign', $contract), ['signed_file' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')])->assertForbidden();

        // Berkas Word di formulir masih konsep, jadi belum dianggap ditandatangani.
        $contract->update(['file_path' => 'contracts/x.docx', 'file_name' => 'x.docx']);
        $this->assertFalse($contract->isSigned());
    }

    public function test_team_role_in_the_budget_follows_to_the_project_and_work_order(): void
    {
        $member = User::factory()->create(['name' => 'Dimas Pratama']);
        $quote = Quote::create([
            'client_id' => Client::factory()->create()->id, 'title' => 'Website', 'issue_date' => today(), 'status' => Quote::STATUS_TERKIRIM,
            'items' => [['description' => 'Pengerjaan', 'quantity' => 1, 'price' => 5000000]],
        ]);
        $this->actingAs($this->director)->put(route('quotes.budget', $quote), [
            'team' => [['user_id' => $member->id, 'role' => 'Desainer UI/UX', 'amount' => 1000000], ['user_id' => $this->director->id, 'role' => '', 'amount' => 500000]],
        ])->assertSessionHasNoErrors();
        $this->get(route('quotes.show', $quote))->assertSee('Desainer UI/UX');

        $this->patch(route('quotes.status', $quote), ['status' => 'diterima'])->assertSessionHas('success');
        $project = Project::query()->sole();
        $this->assertSame('Desainer UI/UX', $project->members()->find($member->id)->pivot->project_role);
        $this->assertSame('Anggota', $project->members()->find($this->director->id)->pivot->project_role);
        $this->get(route('projects.finance', $project))->assertSee('Desainer UI/UX');
        $this->get(route('projects.work-orders.show', WorkOrder::query()->where('user_id', $member->id)->sole()))->assertOk()->assertSee('Desainer UI/UX');
        $this->get(route('projects.work-orders.show', WorkOrder::query()->where('user_id', $this->director->id)->sole()))->assertDontSee('Peran dalam proyek');
    }

    public function test_transaction_description_falls_back_to_its_category(): void
    {
        $project = Project::factory()->create();
        $category = FinanceCategory::firstOrCreate(['name' => 'Hosting'], ['kind' => 'keluar']);
        $data = ['type' => 'keluar', 'nominal' => '1.250.000', 'entry_date' => today()->toDateString(), 'label' => ''];

        $this->actingAs($this->director)->post(route('projects.finance.entries.store', $project), $data)->assertSessionHasErrors('label');
        $this->post(route('projects.finance.entries.store', $project), $data + ['finance_category_id' => $category->id])->assertRedirect(route('projects.finance', $project));
        $entry = FinanceEntry::query()->sole();
        $this->assertSame(['Hosting', 1250000], [$entry->label, $entry->nominal]);
    }
}
