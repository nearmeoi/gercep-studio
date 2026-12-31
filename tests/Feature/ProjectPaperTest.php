<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Contract;
use App\Models\ExpenseClaim;
use App\Models\FinanceAccount;
use App\Models\FinanceEntry;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\Quote;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectPaperTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private User $staff;

    private FinanceEntry $payment;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->staff = User::factory()->create();
        $client = Client::factory()->create(['name' => 'Bu Rina', 'company' => 'Toko Rina']);
        $this->project = Project::factory()->create(['client_id' => $client->id]);
        $this->project->members()->attach($this->staff);
        $items = [['description' => 'Pengerjaan', 'quantity' => 1, 'price' => 2500000]];

        Quote::create(['client_id' => $client->id, 'project_id' => $this->project->id, 'title' => 'Website', 'issue_date' => today(), 'items' => $items, 'status' => Quote::STATUS_DITERIMA]);
        $invoice = Invoice::create(['client_id' => $client->id, 'project_id' => $this->project->id, 'title' => 'Termin pertama', 'issue_date' => today(), 'due_date' => today()->addWeek(), 'items' => $items, 'status' => Invoice::STATUS_TERKIRIM]);
        $this->payment = FinanceEntry::create([
            'project_id' => $this->project->id, 'invoice_id' => $invoice->id, 'type' => 'masuk', 'label' => 'Bayar termin', 'nominal' => 1250000,
            'entry_date' => today(), 'proof_path' => 'finance-proofs/a.pdf', 'proof_name' => 'a.pdf',
            'account_id' => FinanceAccount::create(['name' => 'BCA', 'kind' => 'bank', 'opening_balance' => 0])->id,
        ]);
        FinanceEntry::create(['project_id' => $this->project->id, 'type' => 'keluar', 'label' => 'Beli domain', 'nominal' => 150000, 'entry_date' => today()]);
        ExpenseClaim::create(['user_id' => $this->staff->id, 'project_id' => $this->project->id, 'title' => 'Bensin survei', 'nominal' => 50000, 'expense_date' => today(), 'proof_path' => 'claims/b.jpg', 'proof_name' => 'b.jpg']);
        Contract::create(['project_id' => $this->project->id, 'title' => 'Perjanjian website', 'party_type' => 'klien', 'party_name' => 'Toko Rina', 'start_date' => today()]);
        ProjectDocument::create(['project_id' => $this->project->id, 'category' => 'spesifikasi', 'title' => 'Spesifikasi awal', 'path' => 'x.pdf', 'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 10, 'uploaded_by' => $this->staff->id]);
    }

    public function test_every_paper_of_a_project_shows_in_its_documents(): void
    {
        $this->actingAs(User::factory()->director()->create())->get(route('projects.archive', $this->project))->assertOk()
            ->assertSee('PNW-')->assertSee('INV-')->assertSee($this->payment->receiptNumber())->assertSee('KTR-')
            ->assertSee('Bukti transfer masuk')->assertSee('Bensin survei')->assertSee('Spesifikasi awal')
            ->assertDontSee('Beli domain');

        Invoice::query()->update(['status' => Invoice::STATUS_BATAL]);
        $this->get(route('projects.archive', $this->project))->assertDontSee(route('finance.invoices.print', 1), false);
    }

    public function test_staff_do_not_see_papers_with_money_they_cannot_open(): void
    {
        $this->actingAs($this->staff)->get(route('projects.archive', $this->project))->assertOk()
            ->assertSee('Spesifikasi awal')->assertSee('PNW-')
            ->assertDontSee('INV-')->assertDontSee('KWT-')->assertDontSee('KTR-')->assertDontSee('Bensin survei');

        $this->get(route('finance.transactions.receipt', $this->payment))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('projects.archive', $this->project))->assertForbidden();
    }

    public function test_finance_outside_the_project_sees_its_papers_but_not_team_uploads(): void
    {
        $this->actingAs(User::factory()->finance()->create())->get(route('projects.archive', $this->project))->assertOk()
            ->assertSee('INV-')->assertSee('KWT-')
            ->assertDontSee('Spesifikasi awal')->assertDontSee(route('projects.archive.store', $this->project).'" enctype', false);
    }

    public function test_receipt_states_who_paid_and_the_amount_in_words(): void
    {
        $this->actingAs(User::factory()->finance()->create());

        $this->get(route('finance.transactions.receipt', $this->payment))->assertOk()
            ->assertSee('Toko Rina')->assertSee('Rp 1.250.000')->assertSee('Satu juta dua ratus lima puluh ribu rupiah')->assertSee('Termin pertama');
        $this->get(route('finance.invoices.show', $this->payment->invoice_id))->assertSee(route('finance.transactions.receipt', $this->payment), false);
        $this->get(route('finance.transactions.receipt', FinanceEntry::query()->where('type', 'keluar')->sole()))->assertNotFound();
    }

    public function test_amounts_are_spelled_out(): void
    {
        foreach ([0 => 'nol', 11 => 'sebelas', 15 => 'lima belas', 40 => 'empat puluh', 100 => 'seratus', 111 => 'seratus sebelas', 1000 => 'seribu', 1999 => 'seribu sembilan ratus sembilan puluh sembilan', 11000 => 'sebelas ribu', 100000 => 'seratus ribu', 1000001 => 'satu juta satu', 2500000000 => 'dua miliar lima ratus juta'] as $amount => $words) {
            $this->assertSame($words, Rupiah::words($amount));
        }
    }

    public function test_a_contract_can_be_linked_to_a_project(): void
    {
        $this->actingAs(User::factory()->finance()->create())->post(route('contracts.store'), [
            'title' => 'Kontrak desain', 'party_type' => 'vendor', 'party_name' => 'CV Desain', 'start_date' => today()->toDateString(), 'project_id' => $this->project->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->project->id, Contract::query()->latest('id')->first()->project_id);
    }
}
