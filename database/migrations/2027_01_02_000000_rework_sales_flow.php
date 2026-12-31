<?php

use App\Models\Quote;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('interest', 20)->nullable()->index();
            $table->boolean('helped_before')->default(false);
        });

        Schema::table('follow_ups', function (Blueprint $table) {
            $table->string('interest', 20)->nullable();
            // Catatan sistem (penawaran dikirim, disetujui) tampil di riwayat tapi bukan kontak.
            $table->boolean('is_automatic')->default(false);
        });

        Schema::table('quotes', function (Blueprint $table) {
            $table->json('budget')->nullable();
            $table->unsignedBigInteger('budget_total')->default(0);
            $table->timestamp('budgeted_at')->nullable();
            $table->foreignId('budgeted_by')->nullable()->constrained('users')->nullOnDelete();
        });

        DB::table('clients')->where('status', 'gagal')->update(['interest' => 'tidak']);

        // Dulu jadwal klien Deal diabaikan; tanpa ini semuanya mendadak tampil terlambat.
        DB::table('clients')->where('status', 'deal')->whereDate('next_follow_up_date', '<', today())->update(['next_follow_up_date' => null]);

        $this->moveProspectsToQuotes();
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('budgeted_by');
            $table->dropColumn(['budget', 'budget_total', 'budgeted_at']);
        });

        Schema::table('follow_ups', fn (Blueprint $table) => $table->dropColumn(['interest', 'is_automatic']));

        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['interest']);
            $table->dropColumn(['interest', 'helped_before']);
        });
    }

    /**
     * Calon proyek yang tadinya teks di data klien menjadi draf penawaran.
     * Kolom lamanya dibiarkan sebagai cadangan.
     */
    private function moveProspectsToQuotes(): void
    {
        DB::table('clients')
            ->where('status', '!=', 'gagal')
            ->where(fn ($query) => $query->where('prospective_project_name', '!=', '')->orWhere('prospective_project_description', '!=', ''))
            ->whereNotExists(fn ($query) => $query->from('quotes')->whereColumn('quotes.client_id', 'clients.id'))
            ->whereNotExists(fn ($query) => $query->from('projects')->whereColumn('projects.client_id', 'clients.id'))
            ->orderBy('id')
            ->get()
            ->each(function (object $client): void {
                DB::table('quotes')->insert([
                    'number' => Quote::nextNumber(),
                    'client_id' => $client->id,
                    'title' => $client->prospective_project_name ?: mb_substr('Calon proyek '.$client->name, 0, 160),
                    'issue_date' => today(),
                    'status' => 'draft',
                    'items' => '[]',
                    'total' => 0,
                    'created_by' => $client->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $description = trim((string) $client->prospective_project_description);

                if ($description !== '' && ! str_contains((string) $client->needs_notes, $description)) {
                    DB::table('clients')->where('id', $client->id)->update([
                        'needs_notes' => trim($client->needs_notes."\n\n".$description),
                    ]);
                }
            });
    }
};
