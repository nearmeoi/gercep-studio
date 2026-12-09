<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relations', function (Blueprint $table) {
            $table->id();
            $table->string('relation_code', 20)->unique();
            $table->string('full_name', 160);
            $table->string('nickname', 100)->nullable();
            $table->string('company', 160)->nullable();
            $table->string('position', 160)->nullable();
            $table->string('industry_expertise', 160)->nullable();
            $table->string('whatsapp_number', 30)->nullable();
            $table->string('email_linkedin', 160)->nullable();
            $table->string('introduction_source', 50);
            $table->string('relation_category', 60);
            $table->text('identified_needs')->nullable();
            $table->string('closeness_level', 50);
            $table->date('last_interaction_date')->nullable();
            $table->string('last_interaction_type', 100)->nullable();
            $table->date('next_followup_date')->nullable()->index();
            $table->string('followup_status', 50)->default('Terjadwal')->index();
            $table->text('personal_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relations');
    }
};
