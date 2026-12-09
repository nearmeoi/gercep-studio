<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $clients = DB::table('clients')
            ->where('source', 'referral')
            ->whereNull('referral_code')
            ->orderBy('id')
            ->get(['id', 'created_at']);

        foreach ($clients as $client) {
            $year = $client->created_at
                ? Carbon::parse($client->created_at)->format('Y')
                : now()->format('Y');

            $prefix = 'REF-'.$year.'-';
            $number = 1;

            while (DB::table('clients')->where('referral_code', $prefix.sprintf('%03d', $number))->exists()) {
                $number++;
            }

            DB::table('clients')
                ->where('id', $client->id)
                ->update(['referral_code' => $prefix.sprintf('%03d', $number)]);
        }
    }

    public function down(): void
    {
        // Backfilled referral codes stay in place so existing links remain valid.
    }
};
