<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interaction_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('relation_id')->constrained('relations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('interaction_date');
            $table->string('interaction_type', 100);
            $table->text('summary');
            $table->date('next_followup_date')->nullable();
            $table->timestamps();

            $table->index(['relation_id', 'interaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interaction_logs');
    }
};
