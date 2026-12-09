<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('kind', 20)->default('semua');
            $table->timestamps();
        });

        $now = now();

        DB::table('finance_categories')->insert([
            ['name' => 'Pembayaran Klien', 'kind' => 'masuk', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pemasukan Lain', 'kind' => 'masuk', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Gaji Tim', 'kind' => 'keluar', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Hosting & Domain', 'kind' => 'keluar', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Operasional', 'kind' => 'keluar', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Lainnya', 'kind' => 'keluar', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cadangan Garansi', 'kind' => 'alokasi', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cadangan Pajak', 'kind' => 'alokasi', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_categories');
    }
};
