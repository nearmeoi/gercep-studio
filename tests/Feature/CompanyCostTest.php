<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Budget;
use App\Models\Client;
use App\Models\EmployeeSalary;
use App\Models\ExpenseClaim;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\FinanceTransfer;
use App\Models\PayrollRun;
use App\Models\Project;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Services\FinanceReportService;
use App\Services\FinanceService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyCostTest extends TestCase
{
    use RefreshDatabase;

    private User $finance;

    private User $staff;

    private FinanceAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();

        $this->finance = User::factory()->finance()->create();
        $this->staff = User::factory()->create();
        $this->bank = FinanceAccount::create(['name' => 'Bank', 'kind' => 'bank', 'opening_balance' => 10000000]);
    }

    private function balance(): int
    {
        return FinanceAccount::query()->withBalance()->findOrFail($this->bank->id)->balance;
    }

    private function payment(array $attributes = []): array
    {
        return $attributes + ['entry_date' => today()->toDateString(), 'account_id' => $this->bank->id];
    }

    private function category(string $name): FinanceCategory
    {
        return FinanceCategory::firstOrCreate(['name' => $name], ['kind' => 'keluar']);
    }

    public function test_staff_cannot_open_company_cost_pages(): void
    {
        $bill = Bill::create(['vendor_name' => 'V', 'title' => 'T', 'nominal' => 1000, 'due_date' => today()]);

        foreach (['finance.bills.index', 'finance.bills.create', 'finance.recurring.index', 'finance.claims.index', 'finance.payroll.index', 'finance.reports.profit-loss', 'finance.reports.cash-flow', 'finance.budget'] as $route) {
            $this->actingAs($this->staff)->get(route($route))->assertForbidden();
            $this->actingAs($this->finance)->get(route($route))->assertOk();
        }

        $this->actingAs($this->staff)->get(route('finance.bills.show', $bill))->assertForbidden();
        $this->actingAs($this->staff)->post(route('finance.bills.pay', $bill), $this->payment(['nominal' => 1000]))->assertForbidden();
    }

    public function test_bill_payments_move_the_balance_and_lock_the_bill(): void
    {
        $this->actingAs($this->finance)->post(route('finance.bills.store'), ['vendor_name' => 'Niaga', 'title' => 'Domain', 'nominal' => 500000, 'due_date' => today()->subDay()->toDateString()])->assertSessionHasNoErrors();
        $bill = Bill::sole();
        $this->assertSame('terlambat', $bill->display_status);
        $this->assertSame(10000000, $this->balance());

        $this->post(route('finance.bills.pay', $bill), $this->payment(['nominal' => 600000]))->assertSessionHasErrors('nominal');
        $this->post(route('finance.bills.pay', $bill), $this->payment(['nominal' => 200000]))->assertSessionHasNoErrors();
        $this->assertSame(9800000, $this->balance());
        $this->assertSame(300000, $bill->refresh()->outstanding());

        $this->delete(route('finance.bills.destroy', $bill))->assertSessionHas('error');
        $this->put(route('finance.bills.update', $bill), ['vendor_name' => 'X', 'title' => 'X', 'nominal' => 1, 'due_date' => today()->toDateString()])->assertSessionHas('error');
        $this->assertSame(500000, $bill->refresh()->nominal);

        $this->post(route('finance.bills.pay', $bill), $this->payment(['nominal' => 300000]))->assertSessionHasNoErrors();
        $this->assertSame('lunas', $bill->refresh()->display_status);
        $this->get(route('finance.bills.show', $bill))->assertOk()->assertSee('Sudah lunas');

        FinanceEntry::query()->latest('id')->first()->delete();
        $this->assertSame(300000, $bill->refresh()->outstanding());
    }

    public function test_recurring_expense_creates_each_bill_once_and_keeps_month_end(): void
    {
        $this->travelTo(Carbon::parse('2026-01-28 08:00'));
        $expense = RecurringExpense::create(['title' => 'Sewa', 'vendor_name' => 'Pemilik', 'nominal' => 1000000, 'frequency' => 'bulanan', 'anchor_day' => 31, 'next_due_date' => '2026-01-31', 'is_active' => true]);

        $this->artisan('gercep:recurring-bills')->assertSuccessful();
        $this->artisan('gercep:recurring-bills')->assertSuccessful();
        $this->assertSame(['2026-01-31'], Bill::query()->get()->map(fn ($bill) => $bill->due_date->toDateString())->all());

        $this->travelTo(Carbon::parse('2026-03-30 08:00'));
        $this->actingAs($this->finance)->get(route('finance.bills.index'))->assertOk()->assertSee('Sewa');
        $this->assertSame(['2026-01-31', '2026-02-28', '2026-03-31'], Bill::query()->orderBy('due_date')->get()->map(fn ($bill) => $bill->due_date->toDateString())->all());
        $this->assertSame('2026-04-30', $expense->refresh()->next_due_date->toDateString());

        $expense->update(['is_active' => false]);
        $this->travelTo(Carbon::parse('2026-06-01'));
        $this->assertSame(0, RecurringExpense::generateDueBills());
    }

    public function test_claim_goes_from_request_to_reimbursement(): void
    {
        Storage::fake('local');
        $hidden = Project::factory()->create();
        $payload = ['title' => 'Kabel', 'nominal' => 150000, 'expense_date' => today()->toDateString()];

        $this->actingAs($this->staff)->post(route('claims.store'), $payload)->assertSessionHasErrors('proof');
        $proof = fn () => UploadedFile::fake()->create('nota.pdf', 20, 'application/pdf');
        $this->post(route('claims.store'), $payload + ['project_id' => $hidden->id, 'proof' => $proof()])->assertSessionHasErrors('project_id');
        $this->post(route('claims.store'), $payload + ['proof' => $proof()])->assertSessionHasNoErrors();
        $claim = ExpenseClaim::sole();

        $this->get(route('claims.index'))->assertOk()->assertSee('Kabel');
        $this->get(route('claims.proof', $claim))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('claims.proof', $claim))->assertForbidden();
        $this->patch(route('finance.claims.decide', $claim), ['status' => 'disetujui'])->assertForbidden();

        $this->actingAs($this->finance)->post(route('finance.claims.pay', $claim), $this->payment())->assertSessionHasErrors();
        $this->patch(route('finance.claims.decide', $claim), ['status' => 'ditolak'])->assertSessionHasErrors('decision_note');
        $this->patch(route('finance.claims.decide', $claim), ['status' => 'disetujui'])->assertSessionHasNoErrors();
        $this->get(route('finance.claims.index', ['status' => 'disetujui']))->assertOk()->assertSee('Ganti uangnya');
        $this->post(route('finance.claims.pay', $claim), $this->payment())->assertSessionHasNoErrors();
        $this->post(route('finance.claims.pay', $claim), $this->payment())->assertSessionHasErrors();

        $this->assertSame('dibayar', $claim->refresh()->status);
        $this->assertSame(9850000, $this->balance());
        $this->patch(route('finance.claims.decide', $claim), ['status' => 'ditolak', 'decision_note' => 'x'])->assertForbidden();
        $this->actingAs($this->staff)->delete(route('claims.destroy', $claim));
        $this->assertModelExists($claim);
    }

    public function test_finance_staff_cannot_decide_their_own_claim(): void
    {
        $claim = ExpenseClaim::create(['user_id' => $this->finance->id, 'title' => 'ATK', 'nominal' => 1000, 'expense_date' => today()]);

        $this->actingAs($this->finance)->patch(route('finance.claims.decide', $claim), ['status' => 'disetujui'])->assertForbidden();
        $this->actingAs(User::factory()->director()->create())->patch(route('finance.claims.decide', $claim), ['status' => 'disetujui'])->assertSessionHasNoErrors();
        $this->assertSame('disetujui', $claim->refresh()->status);
    }

    public function test_payroll_is_paid_once_and_can_only_be_reopened_by_admin(): void
    {
        EmployeeSalary::create(['user_id' => $this->staff->id, 'base_salary' => 3000000, 'allowance' => 200000]);
        $other = User::factory()->create();

        $this->actingAs($this->finance)->post(route('finance.payroll.store'), ['period' => '2026-05'])->assertSessionHasNoErrors();
        $this->post(route('finance.payroll.store'), ['period' => '2026-05'])->assertSessionHasErrors('period');
        $run = PayrollRun::sole();
        $item = $run->items()->sole();

        $this->actingAs($this->staff)->get(route('payslips.show', $item))->assertForbidden();
        $this->actingAs($this->finance)->get(route('finance.payroll.show', $run))->assertOk();
        $this->put(route('finance.payroll.update', $run), ['items' => [$item->id => ['base_salary' => 3000000, 'allowance' => 200000, 'bonus' => 500000, 'deduction' => 100000]]])->assertSessionHasNoErrors();
        $this->post(route('finance.payroll.pay', $run), $this->payment())->assertSessionHasNoErrors();
        $this->post(route('finance.payroll.pay', $run), $this->payment())->assertSessionHasErrors();

        $this->assertSame(6400000, $this->balance());
        $this->assertSame(1, FinanceEntry::query()->count());
        $this->put(route('finance.payroll.update', $run), ['items' => [$item->id => ['base_salary' => 1, 'allowance' => 0, 'bonus' => 0, 'deduction' => 0]]]);
        $this->assertSame(3600000, $item->refresh()->net);

        $this->actingAs($this->staff)->get(route('payslips.show', $item))->assertOk()->assertSee('3.600.000');
        $this->get(route('profile.show'))->assertOk()->assertSee('Slip gaji');
        $this->actingAs($other)->get(route('payslips.show', $item))->assertForbidden();
        $this->actingAs($this->finance)->post(route('finance.payroll.reopen', $run))->assertForbidden();
        $this->actingAs(User::factory()->director()->create())->post(route('finance.payroll.reopen', $run))->assertSessionHasNoErrors();
        $this->assertSame(10000000, $this->balance());
        $this->actingAs($this->staff)->get(route('payslips.show', $item))->assertForbidden();
    }

    public function test_commission_leaves_the_account_once_and_is_not_counted_twice(): void
    {
        $client = Client::factory()->referral()->create(['project_value' => 10000000, 'commission_rate' => 10]);
        $payload = ['project_value' => 10000000, 'commission_rate' => 10, 'commission_status' => 'sudah_dibayar', 'account_id' => $this->bank->id];

        $this->actingAs($this->finance)->put(route('referrals.update', $client), $payload)->assertSessionHasNoErrors();
        $this->put(route('referrals.update', $client), $payload)->assertSessionHasNoErrors();

        $this->assertSame(9000000, $this->balance());
        $this->assertSame(1, $client->commissionEntries()->count());
        $this->assertSame(0, app(FinanceService::class)->overview(new Collection, FinanceEntry::query()->get())['outflow']);

        $this->put(route('referrals.update', $client), ['commission_status' => 'belum_dibayar'] + $payload)->assertSessionHasNoErrors();
        $this->assertSame(10000000, $this->balance());
    }

    public function test_reports_exclude_capital_and_reconcile_with_balances(): void
    {
        $capital = FinanceCategory::query()->where('exclude_from_profit', true)->firstOrFail();
        $entry = fn (string $type, int $nominal, string $date, ?int $category = null) => FinanceEntry::create(['type' => $type, 'label' => 'x', 'nominal' => $nominal, 'entry_date' => $date, 'finance_category_id' => $category, 'account_id' => $this->bank->id]);
        $entry('masuk', 5000000, '2026-03-31');
        $entry('masuk', 9000000, '2026-03-05', $capital->id);
        $entry('keluar', 1000000, '2026-03-01');
        $entry('masuk', 700000, '2026-02-28');
        $entry('keluar', 100000, '2026-04-01');
        $cash = FinanceAccount::create(['name' => 'Kas', 'kind' => 'kas', 'opening_balance' => 0]);
        FinanceTransfer::create(['from_account_id' => $this->bank->id, 'to_account_id' => $cash->id, 'nominal' => 250000, 'transfer_date' => '2026-03-10']);

        $reports = app(FinanceReportService::class);
        $this->assertSame(4000000, $reports->profitLoss(2026)['profit'][3]);
        $flow = $reports->cashFlow(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-31'));
        $this->assertSame(['name' => 'Bank', 'opening' => 10700000, 'in' => 14000000, 'out' => 1000000, 'transfer' => -250000, 'closing' => 23450000], $flow['rows']->firstWhere('name', 'Bank'));
        $this->assertSame(0, $flow['total']['transfer']);

        $csv = $this->actingAs($this->finance)->get(route('finance.reports.profit-loss', ['tahun' => 2026, 'unduh' => 1]))->assertOk()->streamedContent();
        $this->assertStringContainsString('Laba bersih', $csv);
        $this->get(route('finance.reports.cash-flow', ['dari' => '2026-03-01', 'sampai' => '2026-03-31']))->assertOk()->assertSee('23.450.000');
    }

    public function test_budget_is_saved_copied_and_compared(): void
    {
        $category = $this->category('Operasional');
        $this->actingAs($this->finance)->put(route('finance.budget.update'), ['bulan' => '2026-03', 'budgets' => [$category->id => 1000000]])->assertSessionHasNoErrors();
        FinanceEntry::create(['type' => 'keluar', 'label' => 'x', 'nominal' => 1200000, 'entry_date' => '2026-04-30', 'finance_category_id' => $category->id]);

        $this->post(route('finance.budget.copy'), ['bulan' => '2026-04'])->assertSessionHasNoErrors();
        $row = app(FinanceReportService::class)->budget(Carbon::parse('2026-04-01'))->first(fn ($row) => $row['category']->is($category));
        $this->assertSame([1000000, 1200000, 120], [$row['budget'], $row['actual'], $row['percent']]);
        $this->get(route('finance.budget', ['bulan' => '2026-04']))->assertOk()->assertSee('120%');

        $this->put(route('finance.budget.update'), ['bulan' => '2026-04', 'budgets' => [$category->id => '']]);
        $this->assertSame(1, Budget::query()->count());
    }
}
