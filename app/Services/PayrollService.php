<?php

namespace App\Services;

use App\Models\EmployeeSalary;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    /** Buat draf penggajian berisi semua anggota aktif yang gajinya sudah diatur. */
    public function open(string $period, User $actor): PayrollRun
    {
        $salaries = EmployeeSalary::query()
            ->whereIn('user_id', User::query()->active()->select('id'))
            ->whereRaw('base_salary + allowance > 0')
            ->get();

        if ($salaries->isEmpty()) {
            throw ValidationException::withMessages(['period' => 'Isi gaji tetap minimal satu anggota lebih dulu.']);
        }

        return DB::transaction(function () use ($period, $actor, $salaries): PayrollRun {
            $run = PayrollRun::create(['period' => $period, 'created_by' => $actor->id]);

            $run->items()->createMany($salaries->map(fn (EmployeeSalary $salary): array => [
                'user_id' => $salary->user_id,
                'base_salary' => $salary->base_salary,
                'allowance' => $salary->allowance,
            ])->all());

            return $run;
        });
    }

    /** Bayar seluruh gaji sekaligus: satu transaksi pengeluaran per anggota. */
    public function pay(PayrollRun $run, int $accountId, string $date, User $actor): void
    {
        DB::transaction(function () use ($run, $accountId, $date, $actor): void {
            $locked = PayrollRun::query()->lockForUpdate()->findOrFail($run->id);
            $items = $locked->items()->with('user:id,name')->where('net', '>', 0)->get();

            if (! $locked->isDraft() || $items->isEmpty()) {
                throw ValidationException::withMessages(['account_id' => 'Penggajian ini sudah dibayar atau belum ada isinya.']);
            }

            $category = FinanceCategory::firstOrCreate(['name' => 'Gaji Tim'], ['kind' => FinanceCategory::KIND_KELUAR]);

            foreach ($items as $item) {
                FinanceEntry::create([
                    'finance_category_id' => $category->id,
                    'type' => FinanceEntry::TYPE_KELUAR,
                    'label' => mb_substr('Gaji '.$locked->period_label.' — '.$item->user->name, 0, 160),
                    'nominal' => $item->net,
                    'entry_date' => $date,
                    'user_id' => $item->user_id,
                    'account_id' => $accountId,
                    'payroll_item_id' => $item->id,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
            }

            $locked->update(['status' => PayrollRun::STATUS_DIBAYAR, 'paid_date' => $date, 'account_id' => $accountId]);
        });
    }

    /** Batalkan pembayaran: transaksinya dihapus dan gaji kembali menjadi draf. */
    public function reopen(PayrollRun $run): void
    {
        DB::transaction(function () use ($run): void {
            FinanceEntry::query()
                ->whereIn('payroll_item_id', PayrollItem::query()->where('payroll_run_id', $run->id)->select('id'))
                ->get()
                ->each->delete();

            $run->update(['status' => PayrollRun::STATUS_DRAFT, 'paid_date' => null, 'account_id' => null]);
        });
    }
}
