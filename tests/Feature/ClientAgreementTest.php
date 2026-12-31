<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Contract;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\User;
use App\Support\AgreementTerms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientAgreementTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();
        $this->director = User::factory()->director()->create(['name' => 'Bu Direktur']);
    }

    private function accepted(): Contract
    {
        $client = Client::factory()->create(['name' => 'Pak Surya', 'company' => 'CV Surya', 'address' => 'Jl. Melati 5']);
        $quote = Quote::create([
            'client_id' => $client->id, 'title' => 'Website toko', 'issue_date' => today(), 'status' => Quote::STATUS_TERKIRIM,
            'items' => [['description' => 'Halaman katalog', 'quantity' => 1, 'price' => 10000000]], 'notes' => "Uang muka 50%.\nGaransi 3 bulan.",
        ]);
        $quote->fixBudget([['user_id' => $this->director->id, 'amount' => 987654]], [], $this->director);
        $this->actingAs($this->director)->patch(route('quotes.status', $quote), ['status' => 'diterima'])->assertSessionHas('success');

        return Contract::query()->sole();
    }

    public function test_agreement_is_ready_to_sign_when_the_client_agrees(): void
    {
        $contract = $this->accepted();
        $this->assertSame([10000000, 'CV Surya', $this->director->id], [$contract->value, $contract->party_name, $contract->signed_by]);

        $page = $this->get(route('contracts.print', $contract))->assertOk()
            ->assertSee('Surat Perjanjian Kerja Sama')->assertSee('Pak Surya')->assertSee('Jl. Melati 5')->assertSee('Bu Direktur')
            ->assertSee('Halaman katalog')->assertSee('sepuluh juta rupiah')->assertSee('Uang muka 50%. Garansi 3 bulan.')
            ->assertSee('Hak dan Kewajiban Pihak Pertama')->assertSee('Hak dan Kewajiban Pihak Kedua')
            ->assertDontSee('987.654');
        $this->assertSame(2, substr_count($page->getContent(), 'class="space"'));
        $page->assertDontSee('Rp10.000');

        $this->get(route('projects.archive', $contract->project))->assertSee($contract->number)->assertSee('perlu ditandatangani');

        Contract::issueFor($contract->project);
        $this->assertSame(1, Contract::query()->count());
    }

    public function test_terms_can_be_changed_per_contract_and_new_defaults_do_not_touch_old_ones(): void
    {
        $contract = $this->accepted();
        Setting::write(['contract_terms' => "Pasal Baru\nIsi baru."]);
        $this->get(route('contracts.print', $contract))->assertSee('Penyelesaian Perselisihan')->assertDontSee('Pasal Baru');
        $this->assertSame("Pasal Baru\nIsi baru.", Contract::create(['title' => 'B', 'party_type' => 'klien', 'party_name' => 'B', 'start_date' => today()])->terms);

        $this->put(route('contracts.update', $contract), [
            'project_id' => $contract->project_id, 'title' => $contract->title, 'party_type' => 'klien', 'party_name' => 'CV Surya',
            'start_date' => today()->toDateString(), 'value' => 10000000, 'terms' => "Ketentuan Khusus\nBerlaku untuk klien ini.",
        ])->assertSessionHasNoErrors();
        $this->get(route('contracts.print', $contract))->assertSee('Ketentuan Khusus')->assertDontSee('Penyelesaian Perselisihan');
    }

    public function test_agreement_is_private_and_only_for_clients(): void
    {
        $contract = $this->accepted();
        $vendor = Contract::create(['title' => 'Sewa', 'party_type' => 'vendor', 'party_name' => 'Graha', 'start_date' => today()]);

        $this->assertNull($vendor->terms);
        $this->get(route('contracts.print', $vendor))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('contracts.print', $contract))->assertForbidden();
    }

    public function test_terms_are_read_as_articles(): void
    {
        $articles = AgreementTerms::articles("Satu\r\nA\r\nB\r\n\r\n\r\nDua\r\nC");

        $this->assertSame([['title' => 'Satu', 'points' => ['A', 'B']], ['title' => 'Dua', 'points' => ['C']]], $articles->all());
        $this->assertCount(6, AgreementTerms::articles(AgreementTerms::DEFAULT));
    }
}
