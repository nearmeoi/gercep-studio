<?php

use App\Models\Contract;
use App\Models\Project;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->text('terms')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('clients', fn (Blueprint $table) => $table->string('address', 500)->nullable());

        // Proyek yang sudah disetujui sebelum fitur ini ada juga mendapat perjanjian.
        Project::query()->whereHas('quote', fn ($query) => $query->whereNotNull('budgeted_at'))->orderBy('id')->get()
            ->each(fn (Project $project) => Contract::issueFor($project));
    }

    public function down(): void
    {
        Schema::table('clients', fn (Blueprint $table) => $table->dropColumn('address'));

        Schema::table('contracts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('signed_by');
            $table->dropColumn('terms');
        });
    }
};
