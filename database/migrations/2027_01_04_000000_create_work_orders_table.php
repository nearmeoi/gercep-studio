<?php

use App\Models\Project;
use App\Models\WorkOrder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('issue_date');
            $table->text('scope')->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'user_id']);
        });

        // Proyek yang sudah disetujui dengan RAB sebelum fitur ini ada juga mendapat SPK.
        Project::query()->whereHas('quote', fn ($query) => $query->whereNotNull('budgeted_at'))->orderBy('id')->get()
            ->each(fn (Project $project) => WorkOrder::issueFor($project));
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
