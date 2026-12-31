<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->index();
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->unsignedBigInteger('commission_paid_amount')->nullable()->after('commission_paid_date');
        });

        // Komisi yang sudah dibayar dihitung dengan aturan lama (nilai proyek
        // klien x rate). Simpan nominal itu agar proyek baru tidak ikut lunas.
        DB::table('clients')
            ->where('commission_status', 'sudah_dibayar')
            ->orderBy('id')
            ->each(function (object $client): void {
                DB::table('clients')->where('id', $client->id)->update([
                    'commission_paid_amount' => (int) round((float) $client->project_value * (float) $client->commission_rate / 100),
                ]);
            });

        // Menghapus proyek tidak boleh ikut menghapus riwayat transaksi.
        Schema::table('finance_entries', function (Blueprint $table) {
            $table->dropForeign(['project_id']);
            $table->foreign('project_id')->references('id')->on('projects')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('finance_entries', function (Blueprint $table) {
            $table->dropForeign(['project_id']);
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('commission_paid_amount');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });
    }
};
