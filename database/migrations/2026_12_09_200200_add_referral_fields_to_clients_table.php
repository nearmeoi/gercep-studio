<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->foreignId('relation_id')->nullable()->index();
            $table->string('referral_code', 30)->nullable()->unique();
            $table->date('commission_paid_date')->nullable();
            $table->string('commission_proof_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropUnique(['referral_code']);
            $table->dropIndex(['relation_id']);
            $table->dropColumn([
                'relation_id',
                'referral_code',
                'commission_paid_date',
                'commission_proof_path',
            ]);
        });
    }
};
