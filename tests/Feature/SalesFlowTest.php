<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinanceEntry;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Relation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SalesFlowTest extends TestCase
{
    use RefreshDatabase;

    private function quote(Client $client, int $price = 10000000, string $title = 'Website toko'): Quote
    {
        return Quote::create([
            'client_id' => $client->id, 'title' => $title, 'issue_date' => today(),
            'items' => $price ? [['description' => 'Pengerjaan', 'quantity' => 1, 'price' => $price]] : [],
        ]);
    }

    private function inGroup(string $group): array
    {
        return Client::query()->inGroup($group)->orderBy('id')->pluck('name')->all();
    }

    public function test_a_client_only_needs_a_name(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('clients.store'), ['name' => 'Dewi', 'prospect_title' => 'Toko online'])
            ->assertSessionHasNoErrors();

        $client = Client::query()->sole();
        $this->assertSame(Client::STATUS_BARU, $client->status);
        $this->assertSame('calon', $client->group());
        $this->assertSame('Toko online', $client->quotes()->sole()->title);
        $this->assertSame('Belum ada harga', $client->quotes()->sole()->nextStep());
        $this->get(route('clients.show', $client))->assertOk()->assertSee('Toko online');
    }

    public function test_groups_separate_prospects_active_and_past_clients(): void
    {
        $prospect = Client::factory()->create(['name' => 'Calon']);
        $this->quote($prospect);
        Client::factory()->create(['name' => 'Lama tanpa data', 'helped_before' => true]);
        $past = Client::factory()->create(['name' => 'Lama']);
        Project::factory()->create(['client_id' => $past->id, 'status' => Project::STATUS_SELESAI]);
        $active = Client::factory()->create(['name' => 'Aktif']);
        Project::factory()->create(['client_id' => $active->id, 'status' => Project::STATUS_BERJALAN]);
        Project::factory()->create(['client_id' => $active->id, 'status' => Project::STATUS_SELESAI]);
        $this->quote($active, 0, 'Calon proyek kedua');
        Client::factory()->deal()->create(['name' => 'Baru deal']);

        $this->assertSame(['Calon'], $this->inGroup('calon'));
        $this->assertSame(['Lama tanpa data', 'Lama'], $this->inGroup('lama'));
        $this->assertSame(['Aktif', 'Baru deal'], $this->inGroup('aktif'));

        // Label per klien harus selalu sama dengan saringannya.
        foreach (array_keys(Client::GROUPS) as $group) {
            foreach (Client::query()->inGroup($group)->withSalesCounts()->get() as $client) {
                $this->assertSame($group, $client->group(), $client->name);
                $this->assertSame($group, $client->fresh()->group(), $client->name);
            }
        }

        $this->actingAs(User::factory()->create())->get(route('clients.index', ['kelompok' => 'aktif']))
            ->assertOk()->assertSee('1 proyek berjalan · 1 selesai · 1 calon proyek')->assertDontSee('Lama tanpa data');
    }

    public function test_follow_up_records_who_contacted_and_updates_interest(): void
    {
        $bagas = User::factory()->create(['name' => 'Bagas Nugroho']);
        $sinta = User::factory()->create(['name' => 'Sinta Dewi']);
        $client = Client::factory()->create();

        $this->actingAs($bagas)->post(route('clients.follow-ups.store', $client), ['note' => 'Tanya harga', 'interest' => 'hangat', 'next_follow_up_date' => today()->addDays(3)->toDateString()])->assertSessionHasNoErrors();
        $this->actingAs($sinta)->post(route('clients.follow-ups.store', $client), ['note' => 'Minta dikirim penawaran', 'interest' => 'panas'])->assertSessionHasNoErrors();

        $client->refresh();
        $this->assertSame('panas', $client->interest);
        $this->assertSame(Client::STATUS_DIHUBUNGI, $client->status);
        $this->assertNull($client->next_follow_up_date);
        $this->assertSame($sinta->id, $client->latestFollowUp->user_id);

        $this->get(route('clients.show', $client))->assertOk()
            ->assertSee('Terakhir dihubungi Sinta Dewi, hari ini')
            ->assertSeeInOrder(['Minta dikirim penawaran', 'Bagas Nugroho', 'Tanya harga']);
        $this->get(route('clients.index'))->assertOk()->assertSee('Dihubungi Sinta hari ini');
    }

    public function test_backdated_note_does_not_become_the_latest_contact(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->create();
        $client->followUps()->create(['user_id' => $user->id, 'follow_up_date' => today(), 'note' => 'Terbaru', 'status' => 'baru']);
        $client->followUps()->create(['user_id' => $user->id, 'follow_up_date' => today()->subWeek(), 'note' => 'Susulan', 'status' => 'baru']);

        $this->assertSame('Terbaru', $client->latestFollowUp->note);
        $this->assertSame('Terbaru', Client::query()->with('latestFollowUp')->sole()->latestFollowUp->note);
    }

    public function test_not_interested_stops_reminders_and_can_be_reopened(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $past = Client::factory()->create(['helped_before' => true, 'status' => Client::STATUS_DEAL]);
        $payload = ['note' => 'Belum butuh', 'interest' => 'tidak', 'next_follow_up_date' => today()->addDay()->toDateString()];

        $this->actingAs($user)->post(route('clients.follow-ups.store', $client), $payload);
        $this->post(route('clients.follow-ups.store', $past), $payload);

        $this->assertSame(Client::STATUS_GAGAL, $client->refresh()->status);
        $this->assertNull($client->next_follow_up_date);
        // Klien yang pernah dibantu tidak berubah jadi gagal.
        $this->assertSame(Client::STATUS_DEAL, $past->refresh()->status);

        $this->post(route('clients.follow-ups.store', $client), ['note' => 'Berubah pikiran', 'interest' => 'panas']);
        $this->assertSame(Client::STATUS_DIHUBUNGI, $client->refresh()->status);
    }

    public function test_existing_clients_are_still_reminded_about_their_next_project(): void
    {
        Client::factory()->deal()->create(['name' => 'Klien lama', 'next_follow_up_date' => today()->subDay()]);

        $this->assertSame(1, Client::overdueFollowUp()->count());
    }

    public function test_quote_is_sent_only_after_the_budget_is_fixed_and_then_starts_a_project(): void
    {
        $sales = User::factory()->create();
        $finance = User::factory()->finance()->create();
        [$designer, $developer] = User::factory()->count(2)->create();
        $client = Client::factory()->referral()->create(['commission_rate' => 10]);
        $quote = $this->quote($client);
        $send = fn (string $status) => $this->actingAs($sales)->patch(route('quotes.status', $quote), ['status' => $status]);

        $send('terkirim')->assertSessionHas('error');
        $this->actingAs($sales)->put(route('quotes.budget', $quote), [])->assertForbidden();
        $this->actingAs($finance)->get(route('dashboard'))->assertSee('Penawaran menunggu RAB');

        $this->actingAs($finance)->put(route('quotes.budget', $quote), [
            'team' => [['user_id' => $designer->id, 'amount' => 2000000], ['user_id' => $developer->id, 'amount' => 3000000], ['user_id' => '', 'amount' => '']],
            'costs' => [['description' => 'Hosting', 'amount' => 500000], ['description' => '', 'amount' => '']],
        ])->assertSessionHasNoErrors();

        $quote->refresh();
        $this->assertSame(5500000, $quote->budget_total);
        $this->assertSame(1000000, $quote->commission());
        $this->assertSame(3500000, $quote->plannedProfit());

        $send('terkirim')->assertSessionHas('success');
        $this->assertSame(Client::STATUS_NEGOSIASI, $client->refresh()->status);
        $send('diterima')->assertSessionHas('celebrate', true);

        $project = Project::query()->sole();
        $this->assertSame(10000000, $project->nilai_kontrak);
        $this->assertSame($project->id, $quote->refresh()->project_id);
        $this->assertEqualsCanonicalizing([$sales->id, $designer->id, $developer->id], $project->members->modelKeys());
        $this->assertSame(['Klien setuju dengan "Website toko".', 'Penawaran "Website toko" dikirim.'], $client->followUps->pluck('note')->all());
        $this->assertNull($client->latestFollowUp, 'Catatan otomatis bukan kontak dengan klien.');

        // Setelah disepakati, anggaran tidak bisa digeser.
        $this->actingAs($finance)->put(route('quotes.budget', $quote), [])->assertSessionHas('error');
        $this->assertSame(5500000, $quote->refresh()->budget_total);
    }

    public function test_changing_the_price_asks_finance_to_check_the_budget_again(): void
    {
        $sales = User::factory()->create();
        $finance = User::factory()->finance()->create();
        $quote = $this->quote(Client::factory()->create());
        $quote->fixBudget([], [], $finance);
        $payload = fn (int $price, string $title = 'Website toko') => ['client_id' => $quote->client_id, 'title' => $title, 'issue_date' => today()->toDateString(), 'items' => [['description' => 'Pengerjaan', 'quantity' => 1, 'price' => $price]]];

        $this->actingAs($sales)->put(route('quotes.update', $quote), $payload(10000000, 'Judul baru'));
        $this->assertTrue($quote->refresh()->isBudgeted());

        $this->put(route('quotes.update', $quote), $payload(7000000));
        $this->assertFalse($quote->refresh()->isBudgeted());
        $this->patch(route('quotes.status', $quote), ['status' => 'diterima'])->assertSessionHas('error');

        $quote->fixBudget([], [], $finance);
        $this->actingAs($finance)->put(route('quotes.update', $quote), $payload(8000000));
        $this->assertTrue($quote->refresh()->isBudgeted());
    }

    public function test_one_client_can_have_many_projects_and_prospects(): void
    {
        $director = User::factory()->director()->create();
        $client = Client::factory()->create();

        foreach (['Website', 'Aplikasi kasir'] as $title) {
            $quote = $this->quote($client, 5000000, $title);
            $quote->fixBudget([], [], $director);
            $this->actingAs($director)->patch(route('quotes.status', $quote), ['status' => 'diterima'])->assertSessionHas('success');
        }
        $this->post(route('clients.prospects.store', $client), ['prospect_title' => 'Perawatan tahunan'])->assertSessionHasNoErrors();
        $lost = $this->quote($client, 1000000, 'Desain logo');
        $this->patch(route('quotes.status', $lost), ['status' => 'ditolak'])->assertSessionHas('success');

        $this->assertSame(2, $client->projects()->count());
        $this->assertSame(1, $client->projects()->where('is_conversion', true)->count());
        $this->assertSame(Client::STATUS_DEAL, $client->refresh()->status);
        $this->get(route('clients.show', $client))->assertOk()
            ->assertSeeInOrder(['Perawatan tahunan', 'Belum ada harga', 'Tidak jadi:', 'Desain logo', 'Aplikasi kasir', 'Website']);
    }

    public function test_budget_and_salaries_are_hidden_from_staff(): void
    {
        $staff = User::factory()->create();
        $finance = User::factory()->finance()->create();
        $quote = $this->quote(Client::factory()->create());
        $quote->fixBudget([['user_id' => $staff->id, 'amount' => 1234567]], [['description' => 'Sewa server', 'amount' => 765432]], $finance);
        $project = Project::factory()->create(['client_id' => $quote->client_id, 'manager_id' => $staff->id]);
        $quote->update(['project_id' => $project->id, 'status' => Quote::STATUS_DITERIMA]);

        foreach ([route('quotes.show', $quote), route('quotes.print', $quote), route('projects.finance', $project), route('clients.show', $quote->client_id)] as $url) {
            $this->actingAs($staff)->get($url)->assertOk()->assertDontSee('1.234.567')->assertDontSee('765.432')->assertDontSee('1234567')->assertDontSee('Sewa server');
        }

        $this->actingAs($finance)->get(route('quotes.show', $quote))->assertOk()->assertSee('1.234.567')->assertSee('Sewa server');
        $this->get(route('quotes.print', $quote))->assertOk()->assertDontSee('1.234.567');
    }

    public function test_project_finance_compares_the_budget_with_actual_spending(): void
    {
        $finance = User::factory()->finance()->create();
        $member = User::factory()->create(['name' => 'Raka Putra']);
        $quote = $this->quote(Client::factory()->create());
        $quote->fixBudget([['user_id' => $member->id, 'amount' => 3000000]], [['description' => 'Domain', 'amount' => 200000]], $finance);
        $project = Project::factory()->create(['client_id' => $quote->client_id]);
        $quote->update(['project_id' => $project->id, 'status' => Quote::STATUS_DITERIMA]);

        foreach ([[$member->id, 1000000], [null, 250000]] as [$userId, $nominal]) {
            FinanceEntry::create(['project_id' => $project->id, 'type' => FinanceEntry::TYPE_KELUAR, 'label' => 'Bayar', 'nominal' => $nominal, 'entry_date' => today(), 'user_id' => $userId]);
        }

        $this->actingAs($finance)->get(route('projects.finance', $project))->assertOk()
            ->assertSee('Rp 1.000.000 dari Rp 3.000.000')->assertSee('Rp 250.000 dari Rp 200.000');
        $this->get(route('projects.finance', [$project, 'bayar' => $member->id]))->assertOk()
            ->assertSee('value="Bayaran Raka Putra"', false)->assertSee('value="2.000.000"', false);
        $this->assertSame(2, FinanceEntry::count());
    }

    public function test_relation_becomes_a_client_once_without_retyping(): void
    {
        $relation = Relation::factory()->create(['full_name' => 'Rama Wijaya', 'whatsapp_number' => '6281234567899', 'relation_category' => Relation::CATEGORIES[0]]);
        $staff = User::factory()->create();

        $this->actingAs($staff)->post(route('relations.client', $relation));
        $this->post(route('relations.client', $relation));

        $client = Client::query()->sole();
        $this->assertSame(['Rama Wijaya', '6281234567899', $relation->id], [$client->name, $client->whatsapp, $client->relation_id]);
        $this->put(route('clients.update', $client), ['name' => 'Rama W.', 'source' => 'direct'])->assertSessionHasNoErrors();
        $this->assertSame($relation->id, $client->refresh()->relation_id);
        $this->get(route('relations.show', $relation))->assertOk()->assertSee('Buka data klien');
    }

    public function test_relations_are_split_by_potential_and_overdue_greetings_surface(): void
    {
        Relation::factory()->create(['full_name' => 'Si Calon', 'relation_category' => Relation::CATEGORIES[0], 'followup_status' => 'Terjadwal', 'next_followup_date' => today()->subDay()]);
        Relation::factory()->create(['full_name' => 'Si Konektor', 'relation_category' => Relation::CATEGORIES[1], 'followup_status' => 'Terjadwal', 'next_followup_date' => today()->addMonth()]);
        Relation::factory()->create(['full_name' => 'Si Keduanya', 'relation_category' => Relation::CATEGORIES[3], 'followup_status' => 'Terjadwal', 'next_followup_date' => today()->addMonth()]);

        $this->actingAs(User::factory()->create())->get(route('relations.index', ['jenis' => 'konektor']))->assertOk()
            ->assertSee('Si Konektor')->assertSee('Si Keduanya')->assertDontSee('Si Calon');
        $this->get(route('relations.index', ['sapa' => 1]))->assertOk()->assertSee('Si Calon')->assertDontSee('Si Konektor');
    }

    public function test_director_dashboard_shows_client_interest(): void
    {
        Client::factory()->create(['name' => 'Klien Panas', 'interest' => 'panas']);
        Client::factory()->create(['name' => 'Klien Ragu', 'interest' => 'dingin']);

        $this->actingAs(User::factory()->director()->create())->get(route('executive'))->assertOk()
            ->assertSee('Ketertarikan klien')->assertSee('Sangat tertarik')->assertSee('Klien Panas')->assertDontSee('Klien Ragu');
    }

    public function test_old_prospect_text_moves_into_a_draft_quote(): void
    {
        $migration = require database_path('migrations/2027_01_02_000000_rework_sales_flow.php');
        $migration->down();

        $client = fn (string $name, array $extra = []): int => DB::table('clients')->insertGetId($extra + ['name' => $name, 'source' => 'direct', 'status' => 'negosiasi', 'created_at' => now(), 'updated_at' => now()]);
        $open = $client('Calon', ['needs_notes' => 'Catatan awal', 'prospective_project_name' => 'Website sekolah', 'prospective_project_description' => 'Dengan PPDB']);
        $lost = $client('Gagal', ['status' => 'gagal', 'prospective_project_name' => 'Tidak jadi']);
        $deal = $client('Deal', ['status' => 'deal', 'prospective_project_name' => 'Sudah proyek', 'next_follow_up_date' => today()->subMonth()]);
        DB::table('projects')->insert(['client_id' => $deal, 'name' => 'Proyek', 'public_token' => 'x', 'status' => 'berjalan', 'created_at' => now(), 'updated_at' => now()]);

        $migration->up();

        $this->assertSame([[$open, 'Website sekolah', 'draft']], Quote::query()->get()->map(fn ($quote) => [$quote->client_id, $quote->title, $quote->status])->all());
        $this->assertSame("Catatan awal\n\nDengan PPDB", Client::find($open)->needs_notes);
        $this->assertSame('tidak', Client::find($lost)->interest);
        $this->assertSame(0, Client::overdueFollowUp()->count());
    }
}
