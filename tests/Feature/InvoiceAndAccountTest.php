<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinanceAccount;
use App\Models\FinanceEntry;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceAndAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $finance;

    private FinanceAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();

        $this->finance = User::factory()->finance()->create();
        $this->bank = FinanceAccount::create(['name' => 'Bank', 'kind' => 'bank', 'opening_balance' => 1000000]);
    }

    private function balance(FinanceAccount $account): int
    {
        return FinanceAccount::query()->withBalance()->findOrFail($account->id)->balance;
    }

    private function invoice(array $attributes = []): Invoice
    {
        return Invoice::create($attributes + [
            'client_id' => Client::factory()->create()->id,
            'title' => 'Termin 1',
            'issue_date' => today()->subDays(3),
            'due_date' => today()->addDays(10),
            'status' => Invoice::STATUS_TERKIRIM,
            'items' => [['description' => 'Desain', 'quantity' => 2, 'price' => 2500000]],
        ]);
    }

    private function payload(array $attributes = []): array
    {
        return $attributes + [
            'client_id' => Client::factory()->create()->id,
            'title' => 'Termin 1',
            'issue_date' => today()->toDateString(),
            'due_date' => today()->addDays(14)->toDateString(),
            'items' => [
                ['description' => 'Desain', 'quantity' => '1.5', 'price' => '2000000'],
                ['description' => 'Hosting', 'quantity' => '1', 'price' => '500000'],
            ],
        ];
    }

    public function test_finance_role_opens_finance_but_not_users_or_other_peoples_projects(): void
    {
        $project = Project::factory()->create();

        foreach (['finance.index', 'finance.accounts.index', 'finance.invoices.index', 'finance.invoices.create', 'referrals.index'] as $route) {
            $this->actingAs($this->finance)->get(route($route))->assertOk();
        }

        $this->actingAs($this->finance)->get(route('projects.finance', $project))->assertOk()->assertDontSee(route('projects.show', $project).'"', false);
        $this->actingAs($this->finance)->get(route('projects.show', $project))->assertForbidden();
        $this->actingAs($this->finance)->get(route('users.index'))->assertForbidden();
        $this->actingAs($this->finance)->get(route('company.settings'))->assertForbidden();
    }

    public function test_staff_cannot_reach_accounts_invoices_or_referrals(): void
    {
        $staff = User::factory()->create();
        $invoice = $this->invoice();

        foreach ([route('finance.accounts.index'), route('finance.invoices.index'), route('finance.invoices.show', $invoice), route('finance.invoices.print', $invoice), route('referrals.index')] as $url) {
            $this->actingAs($staff)->get($url)->assertForbidden();
        }

        $this->actingAs($staff)->post(route('finance.invoices.pay', $invoice), [])->assertForbidden();
    }

    public function test_staff_do_not_see_commission_amounts_on_client_and_relation_pages(): void
    {
        $client = Client::factory()->referral()->create(['project_value' => 12345000, 'commission_rate' => 10]);

        $this->actingAs(User::factory()->create())->get(route('clients.show', $client))->assertOk()->assertDontSee('1.234.500');
        $this->actingAs($this->finance)->get(route('clients.show', $client))->assertOk()->assertSee('1.234.500');
    }

    public function test_balance_follows_entries_and_transfers_but_not_allocations(): void
    {
        $cash = FinanceAccount::create(['name' => 'Kas', 'kind' => 'kas', 'opening_balance' => 0]);
        $project = Project::factory()->create(['nilai_kontrak' => 10000000]);

        foreach ([['masuk', 5000000], ['keluar', 1500000], ['alokasi', 400000]] as [$type, $nominal]) {
            $this->actingAs($this->finance)->post(route('finance.transactions.store'), [
                'type' => $type, 'label' => $type, 'nominal' => $nominal, 'entry_date' => today()->toDateString(),
                'project_id' => $project->id, 'account_id' => $this->bank->id,
            ])->assertSessionHasNoErrors();
        }

        $this->actingAs($this->finance)->post(route('finance.transfers.store'), [
            'from_account_id' => $this->bank->id, 'to_account_id' => $cash->id, 'nominal' => 500000, 'transfer_date' => today()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1000000 + 5000000 - 1500000 - 500000, $this->balance($this->bank));
        $this->assertSame(500000, $this->balance($cash));
        $this->assertNull(FinanceEntry::query()->where('type', 'alokasi')->first()->account_id);

        $this->actingAs($this->finance)->post(route('finance.transfers.store'), [
            'from_account_id' => $this->bank->id, 'to_account_id' => $this->bank->id, 'nominal' => 1, 'transfer_date' => today()->toDateString(),
        ])->assertSessionHasErrorsIn('transfer', 'to_account_id');
    }

    public function test_used_account_cannot_be_deleted_and_old_entries_can_be_assigned(): void
    {
        FinanceEntry::create(['type' => 'masuk', 'label' => 'Lama', 'nominal' => 250000, 'entry_date' => today()]);

        $this->actingAs($this->finance)->get(route('finance.accounts.index'))->assertOk()->assertSee('1 transaksi belum dipasangkan');
        $this->actingAs($this->finance)->post(route('finance.accounts.assign'), ['account_id' => $this->bank->id])->assertSessionHas('success');
        $this->assertSame(1250000, $this->balance($this->bank));

        $this->actingAs($this->finance)->delete(route('finance.accounts.destroy', $this->bank))->assertSessionHas('error');
        $this->assertModelExists($this->bank);
    }

    public function test_invoice_total_is_calculated_on_the_server_and_numbers_are_sequential(): void
    {
        $this->actingAs($this->finance)->post(route('finance.invoices.store'), $this->payload(['total' => 1]))->assertSessionHasNoErrors();
        $this->actingAs($this->finance)->post(route('finance.invoices.store'), $this->payload())->assertSessionHasNoErrors();

        $invoices = Invoice::query()->orderBy('id')->get();
        $this->assertSame([3500000, 3500000], $invoices->pluck('total')->all());
        $this->assertSame(['INV-'.now()->year.'-001', 'INV-'.now()->year.'-002'], $invoices->pluck('number')->all());
        $this->assertSame('draft', $invoices[0]->display_status);

        $this->actingAs($this->finance)->get(route('finance.invoices.edit', $invoices[0]))->assertOk();
        $this->actingAs($this->finance)->get(route('finance.invoices.print', $invoices[0]))->assertOk()->assertSee('3.500.000');
    }

    public function test_payments_update_invoice_balance_and_cannot_exceed_it(): void
    {
        Storage::fake('local');
        $invoice = $this->invoice();
        $pay = fn (int $nominal) => $this->actingAs($this->finance)->post(route('finance.invoices.pay', $invoice), [
            'nominal' => $nominal, 'entry_date' => today()->toDateString(), 'account_id' => $this->bank->id,
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $pay(2000000)->assertSessionHasNoErrors();
        $this->assertSame('sebagian', $invoice->refresh()->display_status);
        $pay(3000001)->assertSessionHasErrors('nominal');
        $pay(3000000)->assertSessionHasNoErrors();
        $this->assertSame('lunas', $invoice->refresh()->display_status);
        $this->assertSame(6000000, $this->balance($this->bank));
        $pay(1)->assertSessionHasErrors('nominal');

        $entry = $invoice->payments()->first();
        $this->actingAs($this->finance)->get(route('finance.transactions.proof', $entry))->assertOk();
        $this->actingAs($this->finance)->get(route('finance.transactions.edit', $entry))->assertRedirect(route('finance.invoices.show', $invoice));
        $this->actingAs($this->finance)->put(route('finance.transactions.update', $entry), [
            'type' => 'masuk', 'label' => 'Ubah', 'nominal' => 1, 'entry_date' => today()->toDateString(),
        ])->assertSessionHas('error');
        $this->assertSame(2000000, $entry->refresh()->nominal);

        $this->actingAs($this->finance)->delete(route('finance.transactions.destroy', [$entry, 'kembali' => 1]))->assertRedirect(route('finance.invoices.show', $invoice));
        $this->assertSame(2000000, $invoice->refresh()->outstanding());
        Storage::disk('local')->assertMissing($entry->proof_path);
    }

    public function test_sent_invoice_is_locked_and_paid_invoice_cannot_be_cancelled(): void
    {
        $invoice = $this->invoice(['due_date' => today()->subDay()]);
        $this->assertSame('terlambat', $invoice->display_status);

        $this->actingAs($this->finance)->put(route('finance.invoices.update', $invoice), $this->payload())->assertSessionHas('error');
        $this->actingAs($this->finance)->delete(route('finance.invoices.destroy', $invoice))->assertSessionHas('error');
        $this->actingAs($this->finance)->get(route('dashboard'))->assertOk()->assertSee('Tagihan klien lewat jatuh tempo');
        $this->actingAs($this->finance)->get(route('finance.invoices.index', ['status' => 'terlambat']))->assertOk()->assertSee($invoice->number);

        $this->actingAs($this->finance)->post(route('finance.invoices.pay', $invoice), ['nominal' => 100, 'entry_date' => today()->toDateString(), 'account_id' => $this->bank->id]);
        $this->actingAs($this->finance)->post(route('finance.invoices.cancel', $invoice))->assertSessionHas('error');
        $this->assertSame(Invoice::STATUS_TERKIRIM, $invoice->refresh()->status);
    }

    public function test_invoice_rejects_a_project_of_another_client(): void
    {
        $project = Project::factory()->create(['client_id' => Client::factory()->create()->id]);

        $this->actingAs($this->finance)
            ->post(route('finance.invoices.store'), $this->payload(['project_id' => $project->id]))
            ->assertSessionHasErrors('project_id');
    }

    public function test_stage_is_completed_approved_by_client_and_invoiced_once(): void
    {
        $project = Project::factory()->create(['client_id' => Client::factory()->create()->id, 'public_enabled' => true]);
        $stage = Milestone::factory()->create(['project_id' => $project->id, 'title' => 'Desain final']);
        $approve = fn (array $data) => $this->post(route('public.projects.milestones.approve', [$project->public_token, $stage->id]), $data);

        $this->actingAs($this->finance)->put(route('milestones.update', $stage), ['title' => 'Desain final', 'amount' => 7654321])->assertSessionHas('success');
        auth()->logout();

        $approve(['approver' => 'Nadia'])->assertNotFound();
        $stage->update(['is_completed' => true]);
        $approve(['approver' => ''])->assertSessionHasErrorsIn('approval', 'approver');
        $approve(['approver' => 'Nadia'])->assertSessionHas('approval_success');
        $this->assertSame('Nadia', $stage->refresh()->approved_by_name);

        $this->get(route('public.projects.show', $project->public_token))->assertOk()->assertSee('Anda setujui')->assertDontSee('7.654.321')->assertDontSee('7654321');

        $this->actingAs($this->finance)->get(route('finance.invoices.index'))->assertOk()->assertSee('Siap ditagih')->assertSee('Desain final');
        $data = $this->payload(['client_id' => $project->client_id, 'project_id' => $project->id, 'milestone_id' => $stage->id]);
        $this->actingAs($this->finance)->post(route('finance.invoices.store'), $data)->assertSessionHasNoErrors();
        $this->actingAs($this->finance)->post(route('finance.invoices.store'), $data)->assertSessionHasErrors('milestone_id');

        $admin = User::factory()->director()->create();
        $this->actingAs($admin)->patch(route('milestones.toggle', $stage))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('milestones.destroy', $stage))->assertSessionHas('error');
        $this->actingAs($admin)->get(route('projects.show', $project))->assertOk()->assertSee('Disetujui klien');
    }

    public function test_approval_is_closed_with_the_public_link_and_cleared_when_stage_reopens(): void
    {
        $project = Project::factory()->create(['public_enabled' => false]);
        $stage = Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => true]);

        $this->post(route('public.projects.milestones.approve', [$project->public_token, $stage->id]), ['approver' => 'X'])->assertNotFound();

        $stage->approve('Klien');
        $stage->update(['is_completed' => false]);
        $this->assertNull($stage->refresh()->approved_at);
    }

    public function test_staff_cannot_set_stage_amount(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create(['manager_id' => $staff->id]);

        $this->actingAs($staff)->post(route('projects.milestones.store', $project), ['title' => 'Tahap', 'amount' => 5000000])->assertSessionHas('success');
        $this->assertNull($project->milestones()->first()->amount);
    }

    public function test_accepted_quote_becomes_a_project_once(): void
    {
        $staff = User::factory()->create();
        $client = Client::factory()->create(['status' => Client::STATUS_NEGOSIASI]);
        $this->actingAs($staff)->post(route('quotes.store'), [
            'client_id' => $client->id, 'title' => 'Website toko', 'issue_date' => today()->toDateString(),
            'items' => [['description' => 'Desain', 'quantity' => 1, 'price' => 9000000]],
        ])->assertSessionHasNoErrors();
        $quote = Quote::query()->sole();

        $this->actingAs($staff)->post(route('quotes.convert', $quote))->assertSessionHas('error');
        $this->actingAs($staff)->patch(route('quotes.status', $quote), ['status' => 'terkirim'])->assertSessionHas('error');
        $this->actingAs($this->finance)->put(route('quotes.budget', $quote), [])->assertSessionHas('success');
        $this->actingAs($staff)->patch(route('quotes.status', $quote), ['status' => 'terkirim'])->assertSessionHas('success');
        $this->actingAs($staff)->patch(route('quotes.status', $quote), ['status' => 'diterima'])->assertSessionHas('celebrate', true);
        $this->assertSame(Client::STATUS_DEAL, $client->refresh()->status);
        $this->actingAs($staff)->put(route('quotes.update', $quote), [])->assertSessionHas('error');

        $project = Project::query()->sole();
        $this->assertSame(9000000, $project->nilai_kontrak);
        $this->assertTrue($project->isVisibleTo($staff));
        $this->actingAs($staff)->post(route('quotes.convert', $quote))->assertSessionHas('error');
        $this->assertSame(1, Project::count());

        foreach ([route('quotes.index'), route('quotes.show', $quote), route('quotes.print', $quote)] as $url) {
            $this->actingAs($staff)->get($url)->assertOk()->assertSee('9.000.000');
        }
        $this->actingAs($this->finance)->get(route('projects.finance', $project))->assertOk()->assertSee('RAB');
    }

    public function test_client_and_project_with_invoices_are_protected_from_deletion(): void
    {
        $admin = User::factory()->director()->create();
        $client = Client::factory()->create();
        $project = Project::factory()->create();
        $this->invoice(['client_id' => $client->id]);
        $this->invoice(['project_id' => $project->id]);

        $this->actingAs($admin)->delete(route('clients.destroy', $client))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('projects.destroy', $project))->assertSessionHas('error');
    }

    public function test_company_settings_appear_on_printed_documents(): void
    {
        $this->actingAs(User::factory()->director()->create())->put(route('company.settings.update'), [
            'company_name' => 'PT Cepat Sekali', 'company_address' => 'Jl. Mawar 1', 'invoice_due_days' => 7,
        ])->assertSessionHasNoErrors();

        $this->assertSame('7', Setting::read('invoice_due_days'));
        $this->actingAs($this->finance)->get(route('finance.invoices.print', $this->invoice()))->assertOk()->assertSee('PT Cepat Sekali')->assertSee('Jl. Mawar 1');
    }

    public function test_search_finds_invoices_only_for_finance(): void
    {
        $invoice = $this->invoice(['title' => 'Pelunasan rahasia']);

        $this->actingAs($this->finance)->getJson(route('search', ['q' => 'Pelunasan rahasia']))->assertOk()->assertSee($invoice->number);
        $this->actingAs(User::factory()->create())->getJson(route('search', ['q' => 'Pelunasan rahasia']))->assertOk()->assertDontSee($invoice->number);
    }
}
