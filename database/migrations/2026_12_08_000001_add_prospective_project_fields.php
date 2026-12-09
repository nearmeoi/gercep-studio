<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('prospective_project_name', 160)->nullable()->after('needs_notes');
            $table->text('prospective_project_description')->nullable()->after('prospective_project_name');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('is_conversion')->default(false)->after('public_enabled')->index();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['is_conversion']);
            $table->dropColumn('is_conversion');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['prospective_project_name', 'prospective_project_description']);
        });
    }
};
