<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Biaya rutin yang membuat tagihan vendor sendiri menjelang jatuh tempo. */
class RecurringExpense extends Model
{
    public const FREQUENCIES = [
        'bulanan' => 'Setiap bulan',
        'tahunan' => 'Setiap tahun',
    ];

    protected $fillable = [
        'title',
        'vendor_name',
        'finance_category_id',
        'nominal',
        'frequency',
        'anchor_day',
        'next_due_date',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'anchor_day' => 'integer',
            'next_due_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, 'finance_category_id');
    }

    /** Tanggal 31 tetap jatuh di akhir bulan pada bulan yang lebih pendek. */
    public function dateAfter(Carbon $date): Carbon
    {
        $next = $date->copy()->startOfMonth()->addMonths($this->frequency === 'tahunan' ? 12 : 1);

        return $next->day(min($this->anchor_day, $next->daysInMonth));
    }

    /**
     * Buat semua tagihan yang sudah waktunya. Aman dipanggil berulang kali:
     * satu jatuh tempo hanya pernah menghasilkan satu tagihan.
     */
    public static function generateDueBills(): int
    {
        $limit = today()->addDays(Bill::LEAD_DAYS);
        $due = fn () => static::query()->where('is_active', true)->whereDate('next_due_date', '<=', $limit);

        if (! $due()->exists()) {
            return 0;
        }

        return DB::transaction(function () use ($due, $limit): int {
            $created = 0;

            foreach ($due()->lockForUpdate()->get() as $expense) {
                while ($expense->next_due_date->lte($limit)) {
                    $exists = Bill::query()
                        ->where('recurring_expense_id', $expense->id)
                        ->whereDate('due_date', $expense->next_due_date)
                        ->exists();

                    if (! $exists) {
                        Bill::create([
                            'vendor_name' => $expense->vendor_name,
                            'title' => mb_substr($expense->title.' — '.$expense->next_due_date->translatedFormat('M Y'), 0, 160),
                            'finance_category_id' => $expense->finance_category_id,
                            'recurring_expense_id' => $expense->id,
                            'nominal' => $expense->nominal,
                            'due_date' => $expense->next_due_date,
                            'created_by' => $expense->created_by,
                        ]);
                        $created++;
                    }

                    $expense->next_due_date = $expense->dateAfter($expense->next_due_date);
                }

                $expense->save();
            }

            return $created;
        });
    }
}
