<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\InteractionLog;
use App\Models\Relation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RelationModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_open_relations_and_create_a_relation(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('relations.index'))
            ->assertOk()
            ->assertSee('Database relasi')
            ->assertSee('Pipeline referral');

        $this->actingAs($staff)
            ->get(route('relations.create'))
            ->assertOk()
            ->assertSee('Tambah relasi');

        $response = $this->actingAs($staff)->post(route('relations.store'), [
            'full_name' => 'Rama Wijaya',
            'nickname' => 'Pak Rama',
            'company' => 'PT Sentosa Abadi',
            'position' => 'Head of Marketing',
            'industry_expertise' => 'Manufaktur',
            'whatsapp_number' => '0812-3456-7899',
            'email_linkedin' => 'rama@sentosa.co.id',
            'introduction_source' => 'Acara/Seminar',
            'relation_category' => 'Potensial Referral / Connector',
            'closeness_level' => 'Hangat / Sesekali Kontak',
            'next_followup_date' => '2026-12-31',
            'followup_status' => 'Terjadwal',
        ]);

        $relation = Relation::firstOrFail();

        $this->assertSame('REL-001', $relation->relation_code);
        $this->assertSame('6281234567899', $relation->whatsapp_number);
        $this->assertSame($staff->id, $relation->created_by);
        $response->assertRedirect(route('relations.show', $relation));

        $this->actingAs($staff)
            ->get(route('relations.show', $relation))
            ->assertOk()
            ->assertSee('Rama Wijaya')
            ->assertSee('Catat interaksi')
            ->assertSee('REL-001');

        $this->actingAs($staff)
            ->get(route('relations.edit', $relation))
            ->assertOk()
            ->assertSee('Edit relasi')
            ->assertSee('PT Sentosa Abadi');
    }

    public function test_relation_validation_requires_a_name_and_valid_options(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->post(route('relations.store'), [
                'introduction_source' => 'Sumber Tidak Dikenal',
                'relation_category' => 'Kategori Tidak Dikenal',
                'closeness_level' => 'Kedekatan Tidak Dikenal',
                'followup_status' => 'Status Tidak Dikenal',
            ])
            ->assertSessionHasErrors(['full_name', 'introduction_source', 'relation_category', 'closeness_level', 'followup_status']);
    }

    public function test_admin_can_delete_relation_but_staff_cannot(): void
    {
        $staff = User::factory()->create();
        $director = User::factory()->director()->create();
        $relation = Relation::factory()->create();

        $this->actingAs($staff)
            ->delete(route('relations.destroy', $relation))
            ->assertForbidden();

        $this->assertDatabaseHas('relations', ['id' => $relation->id]);

        $this->actingAs($director)
            ->delete(route('relations.destroy', $relation))
            ->assertRedirect(route('relations.index'));

        $this->assertDatabaseMissing('relations', ['id' => $relation->id]);
    }

    public function test_admin_relation_page_shows_delete_action(): void
    {
        $director = User::factory()->director()->create();
        $relation = Relation::factory()->create();

        $this->actingAs($director)
            ->get(route('relations.show', $relation))
            ->assertOk()
            ->assertSee('Hapus relasi');
    }

    public function test_relation_with_linked_clients_cannot_be_deleted(): void
    {
        $director = User::factory()->director()->create();
        $relation = Relation::factory()->create();
        Client::factory()->referral()->create(['relation_id' => $relation->id]);

        $this->actingAs($director)
            ->from(route('relations.show', $relation))
            ->delete(route('relations.destroy', $relation))
            ->assertRedirect(route('relations.show', $relation))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('relations', ['id' => $relation->id]);
    }

    public function test_logging_an_interaction_updates_the_relation_follow_up_state(): void
    {
        $staff = User::factory()->create();
        $relation = Relation::factory()->create([
            'followup_status' => 'Terjadwal',
            'last_interaction_date' => null,
            'next_followup_date' => now()->addDays(14),
        ]);

        $this->actingAs($staff)
            ->post(route('relations.interactions.store', $relation), [
                'interaction_date' => '2026-12-08',
                'interaction_type' => 'WhatsApp',
                'summary' => 'Menanyakan kabar dan membahas rencana redesign website.',
                'next_followup_date' => '2026-12-20',
                'followup_status' => 'Menunggu Respon',
            ])
            ->assertRedirect(route('relations.show', $relation));

        $log = InteractionLog::firstOrFail();

        $this->assertSame($relation->id, $log->relation_id);
        $this->assertSame($staff->id, $log->user_id);

        $relation->refresh();

        $this->assertSame('2026-12-08', $relation->last_interaction_date->toDateString());
        $this->assertSame('WhatsApp', $relation->last_interaction_type);
        $this->assertSame('2026-12-20', $relation->next_followup_date->toDateString());
        $this->assertSame('Menunggu Respon', $relation->followup_status);
    }

    public function test_relations_can_be_exported_and_imported_as_csv(): void
    {
        $staff = User::factory()->create();
        $relation = Relation::factory()->create([
            'full_name' => 'Nadia Kusuma',
            'company' => 'Nusantara Digital',
            'whatsapp_number' => '6281234567890',
        ]);

        $export = $this->actingAs($staff)->get(route('relations.export'))->assertOk();
        $content = $export->streamedContent();

        $this->assertStringContainsString('Kode Relasi', $content);
        $this->assertStringContainsString('Nadia Kusuma', $content);
        $this->assertStringContainsString($relation->relation_code, $content);

        $template = $this->actingAs($staff)->get(route('relations.template'))->assertOk();
        $this->assertStringContainsString('nama_lengkap', $template->streamedContent());

        $csv = "nama_lengkap,nama_panggilan,perusahaan,jabatan,industri_keahlian,whatsapp,email_linkedin,sumber_kenal,kategori_relasi,tingkat_kedekatan,jadwal_followup,status_followup,kebutuhan_teridentifikasi,catatan_personal\n"
            ."Rama Wijaya,Pak Rama,PT Sentosa Abadi,Head of Marketing,Manufaktur,081234567899,rama@sentosa.co.id,Acara/Seminar,Potensial Referral / Connector,Hangat / Sesekali Kontak,2026-12-31,Terjadwal,Butuh redesign web,Kenalan di Business Summit\n";

        $this->actingAs($staff)
            ->post(route('relations.import'), [
                'file' => UploadedFile::fake()->createWithContent('relasi.csv', $csv),
            ])
            ->assertRedirect(route('relations.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('relations', [
            'full_name' => 'Rama Wijaya',
            'company' => 'PT Sentosa Abadi',
            'whatsapp_number' => '6281234567899',
        ]);
    }

    public function test_relation_is_visible_in_portal_sidebar_and_global_search(): void
    {
        $staff = User::factory()->create();
        $relation = Relation::factory()->create(['full_name' => 'Rama Wijaya']);

        $this->actingAs($staff)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('Relasi')
            ->assertSee('1 relasi');

        $this->actingAs($staff)
            ->get(route('relations.index'))
            ->assertOk()
            ->assertSee('Tambah relasi')
            ->assertSee('Impor relasi');

        $response = $this->actingAs($staff)
            ->getJson(route('search', ['q' => 'Rama Wijaya']))
            ->assertOk();

        $groups = collect($response->json('groups'))->keyBy('key');

        $this->assertTrue($groups->has('relations'));
        $this->assertSame('Rama Wijaya', $groups['relations']['items'][0]['label']);
        $this->assertSame(route('relations.show', $relation), $groups['relations']['items'][0]['url']);
    }
}
