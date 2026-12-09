<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('project_finances')) {
            return;
        }

        $categories = DB::table('finance_categories')
            ->whereIn('name', ['Pembayaran Klien', 'Lainnya'])
            ->pluck('id', 'name');

        $now = now();

        foreach (['Pembayaran Klien' => 'masuk', 'Lainnya' => 'keluar'] as $name => $kind) {
            if (! isset($categories[$name])) {
                $categories[$name] = DB::table('finance_categories')->insertGetId([
                    'name' => $name,
                    'kind' => $kind,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $rows = DB::table('project_finances')->orderBy('id')->get();

        foreach ($rows as $row) {
            $project = DB::table('projects')->where('id', $row->project_id)->first();

            if ($project === null) {
                continue;
            }

            $projectUpdates = [
                'nilai_kontrak' => max(0, (int) round((float) $row->contract_value)),
            ];

            if ($row->notes !== null && trim((string) $row->notes) !== '') {
                $projectUpdates['finance_notes'] = (string) $row->notes;
            }

            DB::table('projects')->where('id', $row->project_id)->update($projectUpdates);

            $date = Carbon::parse($row->created_at ?? now())->toDateString();

            $entries = [
                [
                    'type' => 'masuk',
                    'category' => 'Pembayaran Klien',
                    'label' => 'Dana masuk (migrasi)',
                    'amount' => (int) round((float) $row->amount_received),
                ],
                [
                    'type' => 'keluar',
                    'category' => 'Lainnya',
                    'label' => 'Biaya (migrasi)',
                    'amount' => (int) round((float) $row->cost_value),
                ],
            ];

            foreach ($entries as $entry) {
                if ($entry['amount'] <= 0) {
                    continue;
                }

                $exists = DB::table('finance_entries')
                    ->where('project_id', $row->project_id)
                    ->where('type', $entry['type'])
                    ->where('label', $entry['label'])
                    ->where('entry_date', $date)
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('finance_entries')->insert([
                    'project_id' => $row->project_id,
                    'finance_category_id' => $categories[$entry['category']],
                    'type' => $entry['type'],
                    'label' => $entry['label'],
                    'nominal' => $entry['amount'],
                    'entry_date' => $date,
                    'notes' => null,
                    'user_id' => null,
                    'percentage' => null,
                    'created_by' => $row->updated_by,
                    'updated_by' => $row->updated_by,
                    'created_at' => $row->created_at ?? $now,
                    'updated_at' => $row->updated_at ?? $row->created_at ?? $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('finance_entries')) {
            return;
        }

        DB::table('finance_entries')
            ->whereIn('label', ['Dana masuk (migrasi)', 'Biaya (migrasi)'])
            ->delete();
    }
};
