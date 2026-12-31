<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->timestamp('signed_at')->nullable()->after('signed_by');
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->string('role', 60)->nullable()->after('signed_by');
        });

        // Berkas PDF atau foto yang sudah tersimpan adalah kontrak yang sudah ditandatangani; Word masih konsep.
        DB::table('contracts')
            ->whereNotNull('file_path')
            ->whereNotLike('file_name', '%.doc')
            ->whereNotLike('file_name', '%.docx')
            ->update(['signed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('contracts', fn (Blueprint $table) => $table->dropColumn('signed_at'));
        Schema::table('work_orders', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
