<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Relation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkActionTest extends TestCase
{
    use RefreshDatabase;

    private function quote(array $attributes = [], bool $budgeted = true): Quote
    {
        $quote = Quote::create($attributes + [
            'client_id' => Client::factory()->create()->id, 'title' => 'Website', 'issue_date' => today(),
            'items' => [['description' => 'Pengerjaan', 'quantity' => 1, 'price' => 5000000]],
        ]);

        if ($budgeted) {
            $quote->fixBudget([], [['description' => 'Hosting', 'amount' => 100000]], User::factory()->finance()->create());
        }

        return $quote;
    }

    public function test_one_note_is_recorded_for_every_selected_client(): void
    {
        $user = User::factory()->create();
        [$late, $planned, $other] = Client::factory()->count(3)->create(['status' => Client::STATUS_BARU, 'interest' => null]);
        $late->update(['next_follow_up_date' => today()->subWeek()]);
        $planned->update(['next_follow_up_date' => today()->addDays(10)]);

        $this->actingAs($user)->post(route('clients.bulk'), [
            'action' => 'perbarui', 'ids' => [$late->id, $planned->id], 'note' => 'Dikirimi ucapan tahun baru', 'interest' => '', 'schedule' => '',
        ])->assertSessionHas('success', '2 klien diperbarui.')->assertSessionMissing('error');

        $this->assertSame($user->id, $late->refresh()->latestFollowUp->user_id);
        $this->assertSame(Client::STATUS_DIHUBUNGI, $late->status);
        $this->assertTrue($late->next_follow_up_date->equalTo(today()->addDays(3)), 'Jadwal yang sudah lewat tidak terus ditagih.');
        $this->assertTrue($planned->refresh()->next_follow_up_date->equalTo(today()->addDays(10)));
        $this->assertNull($other->refresh()->latestFollowUp);
    }

    public function test_interest_and_schedule_can_change_without_adding_history(): void
    {
        $clients = Client::factory()->count(2)->create(['next_follow_up_date' => today()->addDay(), 'interest' => null]);
        $send = fn (array $data) => $this->actingAs(User::factory()->create())->post(route('clients.bulk'), $data + ['action' => 'perbarui', 'ids' => $clients->modelKeys()]);

        $send([])->assertSessionHas('error');
        $send(['interest' => 'panas', 'schedule' => '7'])->assertSessionHas('success');

        foreach ($clients as $client) {
            $this->assertSame('panas', $client->refresh()->interest);
            $this->assertTrue($client->next_follow_up_date->equalTo(today()->addWeek()));
            $this->assertSame(0, $client->followUps()->count());
        }

        $send(['schedule' => '0']);
        $this->assertNull($clients[0]->refresh()->next_follow_up_date);
        $this->assertSame('panas', $clients[0]->interest);
        $send(['interest' => 'ngawur'])->assertSessionHasErrors('interest');
    }

    public function test_only_admins_delete_and_clients_with_history_are_skipped(): void
    {
        [$free, $busy] = Client::factory()->count(2)->create();
        Project::factory()->create(['client_id' => $busy->id]);
        $data = ['action' => 'hapus', 'ids' => [$free->id, $busy->id]];

        $this->actingAs(User::factory()->create())->get(route('clients.index'))->assertDontSee("ask = 'hapus'", false);
        $this->post(route('clients.bulk'), $data)->assertForbidden();
        $this->assertModelExists($free);

        $this->actingAs(User::factory()->director()->create())->post(route('clients.bulk'), $data)
            ->assertSessionHas('success', '1 klien dihapus.')
            ->assertSessionHas('error', 'Dilewati: 1 masih punya proyek, penawaran, atau tagihan.');
        $this->assertModelMissing($free);
        $this->assertModelExists($busy);
    }

    public function test_relations_can_be_greeted_and_turned_into_clients(): void
    {
        $user = User::factory()->create();
        $relations = Relation::factory()->count(2)->create(['next_followup_date' => today()->subDay(), 'followup_status' => Relation::FOLLOWUP_STATUSES[0]]);
        $relations[0]->toClient($user);
        $send = fn (string $action, array $data = []) => $this->actingAs($user)->post(route('relations.bulk'), $data + ['action' => $action, 'ids' => $relations->modelKeys()]);

        $send('sapa')->assertSessionHasErrors('schedule');
        $send('sapa', ['schedule' => '90', 'note' => 'Halo'])->assertSessionHas('success', '2 sapaan dicatat.');
        $this->assertSame(0, Relation::query()->needsGreeting()->count());
        $this->assertSame('Halo', $relations[1]->interactionLogs()->sole()->summary);

        $send('sapa', ['schedule' => '0']);
        $this->assertNull($relations[1]->refresh()->next_followup_date);
        $this->assertSame(1, $relations[1]->interactionLogs()->count());

        $send('klien')->assertSessionHas('success', '1 relasi menjadi calon klien.')->assertSessionHas('error', 'Dilewati: 1 sudah ada di daftar klien.');
        $this->assertSame(2, Client::query()->count());
        $send('hapus')->assertForbidden();
    }

    public function test_quotes_follow_the_same_rules_as_one_by_one(): void
    {
        $user = User::factory()->create();
        $ready = $this->quote();
        $noBudget = $this->quote(budgeted: false);
        $accepted = $this->quote(['status' => Quote::STATUS_DITERIMA]);
        $send = fn (string $action) => $this->actingAs($user)->post(route('quotes.bulk'), ['action' => $action, 'ids' => [$ready->id, $noBudget->id, $accepted->id]]);

        $send('terkirim')->assertSessionHas('success', '1 penawaran ditandai terkirim.')->assertSessionHas('error', 'Dilewati: 1 RAB belum dikunci, 1 sudah diputuskan.');
        $this->assertSame(Quote::STATUS_TERKIRIM, $ready->refresh()->status);
        $this->assertSame(Client::STATUS_NEGOSIASI, $ready->client->status);

        $send('diterima')->assertSessionHasErrors('action');

        $noBudget->update(['created_by' => $user->id]);
        $send('hapus')->assertSessionHas('success', '1 penawaran dihapus.')->assertSessionHas('error', 'Dilewati: 2 bukan draf.');
        $this->assertModelMissing($noBudget);
        $this->assertModelExists($accepted);
    }

    public function test_leaving_the_greeting_date_empty_means_no_reminder(): void
    {
        $relation = Relation::factory()->create(['next_followup_date' => today()]);

        $this->actingAs(User::factory()->create())
            ->post(route('relations.interactions.store', $relation), ['summary' => 'Halo', 'next_followup_date' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull($relation->refresh()->next_followup_date);
    }
}
