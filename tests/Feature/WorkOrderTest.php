<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    private User $finance;

    protected function setUp(): void
    {
        parent::setUp();
        $this->director = User::factory()->director()->create(['name' => 'Bu Direktur']);
        $this->finance = User::factory()->finance()->create();
    }

    private function quote(string $status = Quote::STATUS_TERKIRIM): Quote
    {
        return Quote::create([
            'client_id' => Client::factory()->create()->id, 'title' => 'Website toko', 'issue_date' => today(), 'status' => $status,
            'items' => [['description' => 'Halaman katalog', 'quantity' => 1, 'price' => 10000000]],
        ]);
    }

    private function accept(Quote $quote): void
    {
        $this->actingAs($this->director)->patch(route('quotes.status', $quote), ['status' => 'diterima'])->assertSessionHas('success');
    }

    public function test_each_team_member_gets_an_order_when_the_client_agrees(): void
    {
        [$designer, $developer] = User::factory()->count(2)->create();
        $quote = $this->quote();
        $quote->fixBudget([['user_id' => $designer->id, 'amount' => 2000000], ['user_id' => $developer->id, 'amount' => 3000000]], [], $this->finance);
        $this->assertSame(0, WorkOrder::query()->count(), 'Belum disetujui klien, belum ada perintah kerja.');

        $this->accept($quote);

        $project = Project::query()->sole();
        $orders = $project->workOrders;
        $this->assertSame([$designer->id, $developer->id], $orders->pluck('user_id')->all());
        $this->assertSame([2000000, 3000000], $orders->pluck('amount')->all());

        $this->actingAs($designer)->get(route('projects.work-orders.show', $orders[0]))->assertOk()
            ->assertSee('Surat Perintah Kerja')->assertSee('Website toko')->assertSee('Halaman katalog')
            ->assertSee('Rp 2.000.000')->assertSee('Dua juta rupiah')->assertSee('Bu Direktur');
        $this->get(route('projects.work-orders.show', $orders[1]))->assertForbidden();
        $this->get(route('projects.archive', $project))->assertSee($orders[0]->number)->assertDontSee($orders[1]->number)->assertDontSee('3.000.000');
        $this->actingAs($this->finance)->get(route('projects.archive', $project))->assertSee($orders[0]->number)->assertSee($orders[1]->number);

        WorkOrder::issueFor($project);
        $this->assertSame(2, WorkOrder::query()->count(), 'Tidak terbit dua kali.');
    }

    public function test_budget_without_team_pay_orders_the_project_manager(): void
    {
        $quote = $this->quote();
        $quote->fixBudget([], [], $this->finance);
        $this->accept($quote);

        $order = WorkOrder::query()->sole();
        $this->assertSame([$this->director->id, null], [$order->user_id, $order->amount]);
        $this->actingAs($this->director)->get(route('projects.work-orders.show', $order))->assertOk()->assertDontSee('Bayaran');
    }

    public function test_old_agreement_gets_its_orders_once_the_budget_is_fixed(): void
    {
        $member = User::factory()->create();
        $quote = $this->quote(Quote::STATUS_DITERIMA);
        $this->actingAs($this->director)->post(route('quotes.convert', $quote))->assertSessionHas('success');
        $this->assertSame(0, WorkOrder::query()->count());

        $this->actingAs($this->finance)->put(route('quotes.budget', $quote), ['team' => [['user_id' => $member->id, 'amount' => 500000]]])->assertSessionHasNoErrors();
        $this->assertSame($member->id, WorkOrder::query()->sole()->user_id);
    }
}
