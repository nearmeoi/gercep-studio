<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('company', 160)->nullable();
            $table->string('whatsapp', 30);
            $table->string('email', 160)->nullable();
            $table->text('needs_notes')->nullable();
            $table->string('source', 20)->default('direct')->index();
            $table->string('status', 20)->default('baru')->index();
            $table->string('referred_by', 120)->nullable();
            $table->string('commission_eligible_to', 120)->nullable();
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->string('commission_status', 20)->nullable();
            $table->decimal('project_value', 15, 2)->nullable();
            $table->date('next_follow_up_date')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'next_follow_up_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
