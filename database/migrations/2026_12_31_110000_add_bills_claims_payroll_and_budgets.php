<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_categories', function (Blueprint $table) {
            // Modal dan pinjaman menggerakkan kas, tetapi bukan laba atau rugi.
            $table->boolean('exclude_from_profit')->default(false);
        });

        DB::table('finance_categories')->insertOrIgnore([
            ['name' => 'Modal & Pinjaman', 'kind' => 'semua', 'exclude_from_profit' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('recurring_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('vendor_name', 120);
            $table->foreignId('finance_category_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->string('frequency', 20)->default('bulanan');
            $table->unsignedTinyInteger('anchor_day');
            $table->date('next_due_date')->index();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('vendor_name', 120);
            $table->string('title', 160);
            $table->foreignId('project_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('finance_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recurring_expense_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->date('due_date')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['recurring_expense_id', 'due_date']);
        });

        Schema::create('expense_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('finance_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->unsignedBigInteger('nominal');
            $table->date('expense_date');
            $table->text('notes')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_name', 190)->nullable();
            $table->string('status', 20)->default('diajukan')->index();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('employee_salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('base_salary')->default(0);
            $table->unsignedBigInteger('allowance')->default(0);
            $table->string('bank_detail', 160)->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->string('period', 7)->unique();
            $table->string('status', 20)->default('draft');
            $table->date('paid_date')->nullable();
            $table->foreignId('account_id')->nullable()->constrained('finance_accounts')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('base_salary')->default(0);
            $table->unsignedBigInteger('allowance')->default(0);
            $table->unsignedBigInteger('bonus')->default(0);
            $table->unsignedBigInteger('deduction')->default(0);
            $table->unsignedBigInteger('net')->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['payroll_run_id', 'user_id']);
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finance_category_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7);
            $table->unsignedBigInteger('nominal');
            $table->timestamps();

            $table->unique(['finance_category_id', 'period']);
        });

        Schema::table('finance_entries', function (Blueprint $table) {
            $table->foreignId('bill_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('expense_claim_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('payroll_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('commission_client_id')->nullable()->constrained('clients')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('finance_entries', function (Blueprint $table) {
            foreach (['bill_id', 'expense_claim_id', 'payroll_item_id', 'commission_client_id'] as $column) {
                $table->dropConstrainedForeignId($column);
            }
        });

        foreach (['budgets', 'payroll_items', 'payroll_runs', 'employee_salaries', 'expense_claims', 'bills', 'recurring_expenses'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('finance_categories', function (Blueprint $table) {
            $table->dropColumn('exclude_from_profit');
        });
    }
};
