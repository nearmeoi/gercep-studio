<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Attendance;
use App\Models\Bill;
use App\Models\Budget;
use App\Models\Client;
use App\Models\Contract;
use App\Models\EmployeeSalary;
use App\Models\ExpenseClaim;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\FinanceTransfer;
use App\Models\Invoice;
use App\Models\LeaveRequest;
use App\Models\Project;
use App\Models\Quote;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\PayrollService;
use Illuminate\Database\Seeder;

/**
 * Data contoh rekening, tagihan, dan penawaran. Melengkapi DemoSeeder tanpa
 * mengubah datanya, dan tidak berbuat apa-apa bila sudah pernah dijalankan.
 */
class DemoOperationsSeeder extends Seeder
{
    public function run(FinanceService $finance): void
    {
        $director = User::query()->where('employee_code', 'DIR-001')->firstOrFail();

        $this->finance($finance, $director);
        $this->costs($director);
        $this->company($director);
    }

    private function company(User $director): void
    {
        if (Asset::query()->exists() || LeaveRequest::query()->exists()) {
            return;
        }

        $team = User::query()->active()->orderBy('id')->get();
        $staff = $team->where('role', User::ROLE_STAFF)->values();

        foreach ($team as $index => $user) {
            foreach (range(1, 7) as $back) {
                $day = today()->subDays($back);

                if ($day->isWeekday()) {
                    Attendance::firstOrCreate(['user_id' => $user->id, 'work_date' => $day], ['checked_in_at' => $day->copy()->setTime(8, 40 + $index * 3), 'checked_out_at' => $day->copy()->setTime(17, 10 + $index * 4), 'place' => $index % 3 === 2 ? 'remote' : 'kantor']);
                }
            }
        }

        if ($staff->isNotEmpty()) {
            $start = today()->addWeeks(2)->startOfWeek();
            LeaveRequest::create(['user_id' => $staff[0]->id, 'type' => 'cuti', 'start_date' => $start, 'end_date' => $start->copy()->addDays(2), 'days' => 3, 'reason' => 'Acara keluarga di luar kota']);
        }

        foreach ([['MacBook Air M3', 'Laptop', 17500000, 'baik'], ['Monitor LG 27 inci', 'Monitor', 3200000, 'baik'], ['Kamera Sony ZV-E10', 'Kamera', 9800000, 'perlu_servis']] as $index => [$name, $category, $price, $condition]) {
            Asset::create(['name' => $name, 'category' => $category, 'purchase_price' => $price, 'purchase_date' => today()->subMonths(6), 'condition' => $condition, 'holder_id' => $staff->get($index)?->id])->record('Dicatat pertama kali', $director);
        }

        Contract::create(['title' => 'Perjanjian pengembangan website', 'party_type' => 'klien', 'party_name' => 'Kopi Nusa', 'start_date' => today()->subMonths(2), 'end_date' => today()->addDays(20), 'value' => 45000000, 'created_by' => $director->id]);
        Contract::create(['title' => 'Sewa kantor', 'party_type' => 'vendor', 'party_name' => 'Gedung Graha Karya', 'start_date' => today()->subMonths(4), 'end_date' => today()->addMonths(8), 'value' => 36000000, 'created_by' => $director->id]);
    }

    private function costs(User $director): void
    {
        if (Bill::query()->exists() || EmployeeSalary::query()->exists()) {
            return;
        }

        $bank = FinanceAccount::query()->orderBy('id')->firstOrFail();
        $category = fn (string $name): ?int => FinanceCategory::query()->where('name', $name)->value('id');

        foreach ([
            ['Internet kantor', 'IndiHome', 450000, 'bulanan', 5],
            ['Hosting dan domain klien', 'Niagahoster', 2400000, 'tahunan', 40],
        ] as [$title, $vendor, $nominal, $frequency, $days]) {
            $due = today()->addDays($days);
            RecurringExpense::create(['title' => $title, 'vendor_name' => $vendor, 'nominal' => $nominal, 'frequency' => $frequency, 'anchor_day' => $due->day, 'next_due_date' => $due, 'finance_category_id' => $category('Operasional'), 'created_by' => $director->id]);
        }

        RecurringExpense::generateDueBills();
        Bill::create(['vendor_name' => 'Studio Foto Cahaya', 'title' => 'Foto produk Kopi Nusa', 'nominal' => 1250000, 'due_date' => today()->subDays(2), 'project_id' => Project::query()->where('name', 'Website Kopi Nusa')->value('id'), 'finance_category_id' => $category('Operasional'), 'created_by' => $director->id]);

        $team = User::query()->active()->orderBy('id')->get();

        foreach ($team as $index => $user) {
            EmployeeSalary::create(['user_id' => $user->id, 'base_salary' => $user->isAdmin() ? 7000000 : 4500000 + $index * 100000, 'allowance' => 300000, 'bank_detail' => 'BCA 98765'.$user->id]);
        }

        app(PayrollService::class)->open(today()->format('Y-m'), $director);

        $staff = $team->firstWhere('role', User::ROLE_STAFF);

        if ($staff) {
            ExpenseClaim::create(['user_id' => $staff->id, 'title' => 'Kabel HDMI untuk presentasi', 'nominal' => 185000, 'expense_date' => today()->subDay()]);
            $approved = ExpenseClaim::create(['user_id' => $staff->id, 'title' => 'Transport ke lokasi klien', 'nominal' => 90000, 'expense_date' => today()->subDays(4)]);
            $approved->update(['status' => ExpenseClaim::STATUS_DISETUJUI, 'decided_by' => $director->id, 'decided_at' => now()]);
        }

        foreach (['Operasional' => 3000000, 'Gaji Tim' => 40000000] as $name => $nominal) {
            if ($id = $category($name)) {
                Budget::create(['finance_category_id' => $id, 'period' => today()->format('Y-m'), 'nominal' => $nominal]);
            }
        }
    }

    private function finance(FinanceService $finance, User $director): void
    {
        if (FinanceAccount::query()->exists()) {
            return;
        }

        User::query()->firstOrCreate(['employee_code' => 'KEU-001'], [
            'name' => 'Maya Lestari',
            'email' => 'keuangan@gercep.id',
            'role' => User::ROLE_FINANCE,
            'password' => 'password',
            'is_active' => true,
        ]);

        $bank = FinanceAccount::create(['name' => 'BCA Operasional', 'kind' => 'bank', 'bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'Gercep Studio', 'opening_balance' => 25000000]);
        $cash = FinanceAccount::create(['name' => 'Kas kecil', 'kind' => 'kas', 'opening_balance' => 1000000]);

        FinanceEntry::query()->withoutAccount()->update(['account_id' => $bank->id]);
        FinanceTransfer::create(['from_account_id' => $bank->id, 'to_account_id' => $cash->id, 'nominal' => 1500000, 'transfer_date' => today()->subDays(7), 'notes' => 'Isi kas kecil', 'created_by' => $director->id]);

        $website = Project::query()->where('name', 'Website Kopi Nusa')->firstOrFail();
        $stage = $website->milestones()->where('is_completed', true)->first();
        $stage?->update(['amount' => 6750000]);
        $stage?->approve('Nadia Kusuma');

        $invoice = Invoice::create([
            'client_id' => $website->client_id,
            'project_id' => $website->id,
            'account_id' => $bank->id,
            'title' => 'Termin 3 — development Website Kopi Nusa',
            'issue_date' => today()->subDays(20),
            'due_date' => today()->subDays(6),
            'status' => Invoice::STATUS_TERKIRIM,
            'items' => [['description' => 'Development halaman menu dan pemesanan', 'quantity' => 1, 'price' => 4500000]],
            'created_by' => $director->id,
        ]);
        $finance->payInvoice($invoice, ['nominal' => 1500000, 'entry_date' => today()->subDays(5)->toDateString(), 'account_id' => $bank->id], $director);

        $fajar = Client::query()->where('email', 'fajar@sinarabadi.co.id')->first();

        if ($fajar) {
            Quote::create([
                'client_id' => $fajar->id,
                'title' => 'Sistem kasir dan stok',
                'issue_date' => today()->subDays(3),
                'valid_until' => today()->addDays(11),
                'status' => Quote::STATUS_TERKIRIM,
                'items' => [
                    ['description' => 'Aplikasi kasir berbasis web', 'quantity' => 1, 'price' => 18000000],
                    ['description' => 'Modul pencatatan stok', 'quantity' => 1, 'price' => 9000000],
                    ['description' => 'Pelatihan tim (sesi)', 'quantity' => 2, 'price' => 750000],
                ],
                'notes' => "Pembayaran 50% di awal, 50% setelah serah terima.\nGaransi perbaikan 3 bulan.",
                'created_by' => $director->id,
            ]);
        }
    }
}
