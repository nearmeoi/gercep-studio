<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('work_date')->index();
            $table->dateTime('checked_in_at');
            $table->dateTime('checked_out_at')->nullable();
            $table->string('place', 20)->default('kantor');
            $table->timestamps();

            $table->unique(['user_id', 'work_date']);
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->date('start_date')->index();
            $table->date('end_date');
            $table->unsignedSmallInteger('days');
            $table->string('reason', 500);
            $table->string('status', 20)->default('diajukan')->index();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->string('category', 60);
            $table->string('serial_number', 120)->nullable();
            $table->string('condition', 20)->default('baik');
            $table->foreignId('holder_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('purchase_date')->nullable();
            $table->unsignedBigInteger('purchase_price')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('asset_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('holder_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('condition', 20);
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->string('title', 160);
            $table->string('party_type', 20);
            $table->string('party_name', 120);
            $table->date('start_date');
            $table->date('end_date')->nullable()->index();
            $table->unsignedBigInteger('value')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name', 190)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['contracts', 'asset_logs', 'assets', 'leave_requests', 'attendances'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
