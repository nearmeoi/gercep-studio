<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->unsignedBigInteger('nilai_kontrak')->default(0)->after('is_conversion');
            $table->text('finance_notes')->nullable()->after('nilai_kontrak');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['nilai_kontrak', 'finance_notes']);
        });
    }
};
