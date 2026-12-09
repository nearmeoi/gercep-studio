<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('whatsapp', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('clients')->whereNull('whatsapp')->update(['whatsapp' => '']);

        Schema::table('clients', function (Blueprint $table) {
            $table->string('whatsapp', 30)->nullable(false)->change();
        });
    }
};
