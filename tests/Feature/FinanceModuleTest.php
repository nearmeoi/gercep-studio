<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class FinanceModuleTest extends TestCase
{
    use RefreshDatabase;

    private function categoryId(string $name, string $kind): int
    {
        return (int) FinanceCategory::query()->where('name', $name)->value('id')
            ?: FinanceCategory::create(['name' => $name, 'kind' => $kind])->id;
    }

    private function entry(Project $project, array $attributes = []): FinanceEntry
    {
        return FinanceEntry::create(array_merge([
            'project_id' => $project->id,
            'finance_category_id' => $this->categoryId('Operasional', FinanceEntry::TYPE_KELUAR),
            'type' => FinanceEntry::TYPE_KELUAR,
            'label' => 'Pengeluaran proyek',
            'nominal' => 1000000,
            'entry_date' => today(),
        ], $attributes));
    }

    public function test_finance_team_helper_and_gates_follow_the_role_hierarchy(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $director = User::factory()->director()->create();
        $staff = User::factory()->create();
        $project = Project::factory()->create();

        $this->assertTrue($superadmin->isFinanceTeam());
        $this->assertTrue($director->isFinanceTeam());
        $this->assertFalse($staff->isFinanceTeam());

        $this->assertTrue(Gate::forUser($director)->allows('view-finance'));
        $this->assertTrue(Gate::forUser($director)->allows('manage-finance'));
        $this->assertTrue(Gate::forUser($director)->allows('manage-project-finance', $project));
        $this->assertFalse(Gate::forUser($staff)->allows('view-finance'));
        $this->assertFalse(Gate::forUser($staff)->allows('manage-finance'));
        $this->assertFalse(Gate::forUser($staff)->allows('manage-project-finance', $project));
        $this->assertFalse(Gate::forUser($staff)->allows('view-project-finance', $project));

        $project->members()->attach($staff->id, ['project_role' => 'Anggota']);

        $this->assertTrue(Gate::forUser($staff)->allows('view-project-finance', $project));
        $this->assertFalse(Gate::forUser($staff)->allows('manage-project-finance', $project));
    }

    public function test_staff_is_forbidden_from_every_finance_module_route(): void
    {
        $staff = User::factory()->create();

        $routes = [
            route('finance.index'),
            route('finance.transactions.index'),
            route('finance.transactions.create'),
            route('finance.transactions.export'),
            route('finance.projects'),
            route('finance.reserves.index'),
            route('finance.categories.index'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($staff)->get($url)->assertForbidden();
        }
    }

    public function test_finance_team_can_open_every_finance_page(): void
    {
        $director = User::factory()->director()->create();
        $project = Project::factory()->create(['nilai_kontrak' => 10000000]);
        $this->entry($project, ['label' => 'Hosting tahunan']);

        $this->actingAs($director)->get(route('finance.index'))->assertOk()->assertSee('Ringkasan keuangan');
        $this->actingAs($director)->get(route('finance.transactions.index'))->assertOk()->assertSee('Hosting tahunan');
        $this->actingAs($director)->get(route('finance.transactions.create'))->assertOk();
        $this->actingAs($director)->get(route('finance.projects'))->assertOk()->assertSee($project->name);
        $this->actingAs($director)->get(route('finance.reserves.index'))->assertOk();
        $this->actingAs($director)->get(route('finance.categories.index'))->assertOk();
        $this->actingAs($director)->get(route('finance.transactions.edit', FinanceEntry::first()))->assertOk();
    }

    public function test_staff_member_reads_project_finance_but_salary_nominals_are_masked(): void
    {
        $staff = User::factory()->create(['name' => 'Salsabila']);
        $colleague = User::factory()->create(['name' => 'Bagas']);
        $project = Project::factory()->create(['nilai_kontrak' => 12000000]);
        $project->members()->attach($staff->id, ['project_role' => 'Anggota']);
        $project->members()->attach($colleague->id, ['project_role' => 'Anggota']);

        $this->entry($project, [
            'type' => FinanceEntry::TYPE_MASUK,
            'finance_category_id' => $this->categoryId('Pembayaran Klien', 'masuk'),
            'label' => 'Pembayaran termin 1',
            'nominal' => 5000000,
        ]);
        $this->entry($project, [
            'type' => FinanceEntry::TYPE_KELUAR,
            'finance_category_id' => $this->categoryId('Gaji Tim', 'keluar'),
            'label' => 'Gaji Salsabila',
            'nominal' => 4000000,
            'user_id' => $staff->id,
        ]);
        $this->entry($project, [
            'type' => FinanceEntry::TYPE_KELUAR,
            'finance_category_id' => $this->categoryId('Gaji Tim', 'keluar'),
            'label' => 'Gaji Bagas',
            'nominal' => 6000000,
            'user_id' => $colleague->id,
        ]);

        $this->actingAs($staff)
            ->get(route('projects.finance', $project))
            ->assertOk()
            ->assertSee('Baca saja')
            ->assertSee('Gaji Salsabila')
            ->assertSee('Rp 4.000.000')
            ->assertDontSee('Rp 6.000.000')
            ->assertSee('Disembunyikan')
            ->assertSee('Rp 5.000.000')
            ->assertSee('Rp 10.000.000')
            ->assertDontSee('Tambah transaksi proyek')
            ->assertDontSee('Simpan pengaturan');

        $this->actingAs(User::factory()->director()->create())
            ->get(route('projects.finance', $project))
            ->assertOk()
            ->assertSee('Rp 6.000.000')
            ->assertSee('Tambah transaksi proyek');
    }

    public function test_staff_outside_the_project_gets_forbidden_and_managers_can_read(): void
    {
        $outsider = User::factory()->create();
        $manager = User::factory()->create();
        $project = Project::factory()->create(['manager_id' => $manager->id]);

        $this->actingAs($outsider)
            ->get(route('projects.finance', $project))
            ->assertForbidden();

        $this->actingAs($manager)
            ->get(route('projects.finance', $project))
            ->assertOk()
            ->assertSee('Baca saja');
    }

    public function test_finance_team_manages_transactions_with_integer_rupiah(): void
    {
        $director = User::factory()->director()->create();
        $project = Project::factory()->create();

        $this->actingAs($director)
            ->post(route('finance.transactions.store'), [
                'project_id' => $project->id,
                'type' => FinanceEntry::TYPE_MASUK,
                'finance_category_id' => $this->categoryId('Pembayaran Klien', 'masuk'),
                'label' => 'Termin pertama',
                'nominal' => 'Rp 1.234.567',
                'entry_date' => today()->format('Y-m-d'),
                'notes' => 'Pembayaran via transfer.',
            ])
            ->assertRedirect(route('finance.transactions.index', ['project_id' => $project->id]));

        $entry = FinanceEntry::query()->firstOrFail();

        $this->assertSame(1234567, $entry->nominal);
        $this->assertSame(FinanceEntry::TYPE_MASUK, $entry->type);
        $this->assertSame($director->id, $entry->created_by);

        $this->actingAs($director)
            ->put(route('finance.transactions.update', $entry), [
                'type' => FinanceEntry::TYPE_KELUAR,
                'finance_category_id' => $this->categoryId('Operasional', 'keluar'),
                'label' => 'Revisi transaksi',
                'nominal' => '2.500.000',
                'entry_date' => today()->format('Y-m-d'),
            ])
            ->assertRedirect(route('finance.transactions.index', ['project_id' => $project->id]));

        $this->assertSame(2500000, $entry->fresh()->nominal);
        $this->assertSame(FinanceEntry::TYPE_KELUAR, $entry->fresh()->type);

        $this->actingAs($director)
            ->delete(route('finance.transactions.destroy', $entry))
            ->assertRedirect(route('finance.transactions.index', ['project_id' => $project->id]));

        $this->assertDatabaseMissing('finance_entries', ['id' => $entry->id]);
    }

    public function test_reserve_percentage_is_computed_from_the_project_contract(): void
    {
        $director = User::factory()->director()->create();
        $project = Project::factory()->create(['nilai_kontrak' => 20000000]);

        $this->actingAs($director)
            ->post(route('finance.reserves.store'), [
                'project_id' => $project->id,
                'finance_category_id' => $this->categoryId('Cadangan Pajak', 'alokasi'),
                'label' => 'Cadangan pajak 5%',
                'mode' => 'persen',
                'percentage' => '5',
                'entry_date' => today()->format('Y-m-d'),
            ])
            ->assertRedirect(route('finance.reserves.index'));

        $entry = FinanceEntry::query()->firstOrFail();

        $this->assertSame(FinanceEntry::TYPE_ALOKASI, $entry->type);
        $this->assertSame(1000000, $entry->nominal);
        $this->assertSame(5.0, (float) $entry->percentage);
    }

    public function test_categories_can_be_managed_but_used_categories_are_protected(): void
    {
        $director = User::factory()->director()->create();

        $this->actingAs($director)
            ->post(route('finance.categories.store'), [
                'name' => 'Peralatan Studio',
                'kind' => FinanceCategory::KIND_KELUAR,
            ])
            ->assertRedirect(route('finance.categories.index'));

        $category = FinanceCategory::query()->where('name', 'Peralatan Studio')->firstOrFail();

        $this->actingAs($director)
            ->put(route('finance.categories.update', $category), [
                'name' => 'Peralatan & Studio',
                'kind' => FinanceCategory::KIND_KELUAR,
            ])
            ->assertRedirect(route('finance.categories.index'));

        $this->assertSame('Peralatan & Studio', $category->fresh()->name);

        $project = Project::factory()->create();
        $this->entry($project, ['finance_category_id' => $category->id]);

        $this->actingAs($director)
            ->delete(route('finance.categories.destroy', $category))
            ->assertRedirect(route('finance.categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('finance_categories', ['id' => $category->id]);
    }

    public function test_csv_export_streams_filtered_transactions_for_the_finance_team_only(): void
    {
        $director = User::factory()->director()->create();
        $staff = User::factory()->create();
        $project = Project::factory()->create(['name' => 'Website Kopi Nusa']);
        $this->entry($project, ['label' => 'Ekspor termin satu', 'nominal' => 4500000]);

        $response = $this->actingAs($director)
            ->get(route('finance.transactions.export', ['project_id' => $project->id]))
            ->assertOk();

        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));

        $content = $response->streamedContent();

        $this->assertStringContainsString('Tanggal', $content);
        $this->assertStringContainsString('Ekspor termin satu', $content);
        $this->assertStringContainsString('Website Kopi Nusa', $content);
        $this->assertStringContainsString('4500000', $content);

        $this->actingAs($staff)
            ->get(route('finance.transactions.export'))
            ->assertForbidden();
    }

    public function test_referral_commission_is_displayed_without_being_stored_as_an_entry(): void
    {
        $director = User::factory()->director()->create();
        $client = Client::factory()->referral()->deal()->create([
            'project_value' => 10000000,
            'commission_rate' => 10,
        ]);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'nilai_kontrak' => 20000000,
        ]);

        $before = FinanceEntry::query()->count();

        $this->actingAs($director)
            ->get(route('projects.finance', $project))
            ->assertOk()
            ->assertSee('Komisi referral')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Rp 19.000.000');

        $this->assertSame($before, FinanceEntry::query()->count());
    }

    public function test_public_project_page_never_exposes_finance_data(): void
    {
        $project = Project::factory()->create([
            'public_enabled' => true,
            'nilai_kontrak' => 98765432,
            'finance_notes' => 'CATATAN-KEUANGAN-RAHASIA',
        ]);
        $this->entry($project, [
            'label' => 'GAJI-RAHASIA-INTERNAL',
            'nominal' => 8765432,
            'notes' => 'CATATAN-TRANSAKSI-RAHASIA',
        ]);

        $this->get(route('public.projects.show', $project->public_token))
            ->assertOk()
            ->assertDontSee('GAJI-RAHASIA-INTERNAL')
            ->assertDontSee('CATATAN-TRANSAKSI-RAHASIA')
            ->assertDontSee('CATATAN-KEUANGAN-RAHASIA')
            ->assertDontSee('98.765.432')
            ->assertDontSee('Nilai kontrak');
    }

    public function test_legacy_finance_rows_migrate_without_changing_totals_and_stay_intact(): void
    {
        $director = User::factory()->director()->create();
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();

        DB::table('project_finances')->insert([
            [
                'project_id' => $projectA->id,
                'contract_value' => 10000000,
                'amount_received' => 4000000,
                'cost_value' => 2500000,
                'notes' => 'Catatan lama A',
                'updated_by' => $director->id,
                'created_at' => now()->subDays(12),
                'updated_at' => now()->subDays(10),
            ],
            [
                'project_id' => $projectB->id,
                'contract_value' => 5000000,
                'amount_received' => 5000000,
                'cost_value' => 0,
                'notes' => null,
                'updated_by' => null,
                'created_at' => now()->subDays(20),
                'updated_at' => now()->subDays(20),
            ],
        ]);

        $before = DB::table('project_finances')->orderBy('id')->get();

        $migration = require database_path('migrations/2026_12_09_100300_migrate_project_finances_to_finance_entries.php');
        $migration->up();

        foreach ($before as $row) {
            $project = Project::query()->findOrFail($row->project_id);

            $this->assertSame((int) round((float) $row->contract_value), $project->nilai_kontrak);
            $this->assertSame(
                (int) round((float) $row->amount_received),
                (int) FinanceEntry::query()->where('project_id', $row->project_id)->where('type', 'masuk')->sum('nominal'),
            );
            $this->assertSame(
                (int) round((float) $row->cost_value),
                (int) FinanceEntry::query()->where('project_id', $row->project_id)->where('type', 'keluar')->sum('nominal'),
            );
        }

        $this->assertSame('Catatan lama A', $projectA->fresh()->finance_notes);
        $this->assertDatabaseHas('project_finances', ['project_id' => $projectA->id, 'contract_value' => 10000000]);
        $this->assertDatabaseHas('finance_entries', [
            'project_id' => $projectA->id,
            'type' => 'masuk',
            'label' => 'Dana masuk (migrasi)',
            'nominal' => 4000000,
        ]);
        $this->assertDatabaseHas('finance_entries', [
            'project_id' => $projectA->id,
            'type' => 'keluar',
            'label' => 'Biaya (migrasi)',
            'nominal' => 2500000,
        ]);

        $count = FinanceEntry::query()->where('project_id', $projectA->id)->count();

        $migration->up();

        $this->assertSame($count, FinanceEntry::query()->where('project_id', $projectA->id)->count());
        $this->assertSame(4000000, (int) FinanceEntry::query()->where('project_id', $projectA->id)->where('type', 'masuk')->sum('nominal'));
        $this->assertSame(2500000, (int) FinanceEntry::query()->where('project_id', $projectA->id)->where('type', 'keluar')->sum('nominal'));
        $this->assertSame(10000000, $projectA->fresh()->nilai_kontrak);
    }
}
