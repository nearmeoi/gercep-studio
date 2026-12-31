<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('finance_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('kind', 20)->default('bank');
            $table->string('bank_name', 80)->nullable();
            $table->string('account_number', 40)->nullable();
            $table->string('account_holder', 120)->nullable();
            $table->bigInteger('opening_balance')->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('finance_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_account_id')->constrained('finance_accounts')->restrictOnDelete();
            $table->foreignId('to_account_id')->constrained('finance_accounts')->restrictOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->date('transfer_date')->index();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('milestones', function (Blueprint $table) {
            $table->unsignedBigInteger('amount')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('approved_by_name', 120)->nullable();
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->date('issue_date');
            $table->date('valid_until')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->json('items');
            $table->unsignedBigInteger('total')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('finance_accounts')->restrictOnDelete();
            $table->string('title', 160);
            $table->date('issue_date');
            $table->date('due_date')->index();
            $table->string('status', 20)->default('draft')->index();
            $table->json('items');
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('finance_entries', function (Blueprint $table) {
            $table->foreignId('account_id')->nullable()->constrained('finance_accounts')->restrictOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('proof_path')->nullable();
            $table->string('proof_name', 190)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('finance_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
            $table->dropConstrainedForeignId('account_id');
            $table->dropColumn(['proof_path', 'proof_name']);
        });

        Schema::dropIfExists('invoices');
        Schema::dropIfExists('quotes');

        Schema::table('milestones', function (Blueprint $table) {
            $table->dropColumn(['amount', 'approved_at', 'approved_by_name']);
        });

        Schema::dropIfExists('finance_transfers');
        Schema::dropIfExists('finance_accounts');
        Schema::dropIfExists('settings');
    }
};
