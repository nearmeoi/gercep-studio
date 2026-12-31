<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientConversionTest extends TestCase
{
    use RefreshDatabase;

    public function test_whatsapp_button_uses_normalized_number_on_list_and_detail(): void
    {
        $staff = User::factory()->create();
        $client = Client::factory()->create([
            'name' => 'Nadia Kusuma',
            'whatsapp' => '0812-3456 7890',
        ]);

        $this->assertSame('6281234567890', $client->normalizedWhatsApp());
        $this->assertSame('https://wa.me/6281234567890', $client->whatsappUrl());

        $this->actingAs($staff)->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('Hubungi WA')
            ->assertSee('https://wa.me/6281234567890', false);

        $this->actingAs($staff)->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Hubungi WA')
            ->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_whatsapp_button_is_hidden_when_number_is_empty(): void
    {
        $staff = User::factory()->create();
        $client = Client::factory()->create([
            'name' => 'Tanpa Nomor',
            'whatsapp' => null,
        ]);

        $this->assertNull($client->normalizedWhatsApp());
        $this->assertNull($client->whatsappUrl());

        $this->actingAs($staff)->get(route('clients.show', $client))
            ->assertOk()
            ->assertDontSee('Hubungi WA')
            ->assertDontSee('https://wa.me/', false);

        $this->actingAs($staff)->get(route('clients.index'))
            ->assertOk()
            ->assertDontSee('Hubungi WA')
            ->assertDontSee('https://wa.me/', false);
    }

    public function test_prospective_project_fields_are_optional_and_editable(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->post(route('clients.store'), [
            'name' => 'Klien Calon',
            'whatsapp' => '',
            'source' => Client::SOURCE_DIRECT,
            'status' => Client::STATUS_NEGOSIASI,
        ])->assertRedirect();

        $client = Client::where('name', 'Klien Calon')->firstOrFail();
        $this->assertNull($client->prospective_project_name);
        $this->assertNull($client->prospective_project_description);

        $this->actingAs($staff)->put(route('clients.update', $client), [
            'name' => 'Klien Calon',
            'whatsapp' => '0812 1111 2222',
            'source' => Client::SOURCE_DIRECT,
            'status' => Client::STATUS_NEGOSIASI,
            'prospective_project_name' => 'Website Katalog',
            'prospective_project_description' => 'Katalog produk dengan pembayaran.',
        ])->assertRedirect();

        $client->refresh();
        $this->assertSame('Website Katalog', $client->prospective_project_name);
        $this->assertSame('Katalog produk dengan pembayaran.', $client->prospective_project_description);
    }

    public function test_deal_client_can_be_converted_into_prefilled_project_once(): void
    {
        $staff = User::factory()->create();
        $client = Client::factory()->referral()->deal()->create([
            'name' => 'Nadia Kusuma',
            'whatsapp' => '081200000001',
            'prospective_project_name' => 'Website Kopi Nusa',
            'prospective_project_description' => 'Website profil dan katalog.',
            'referred_by' => 'Andra Wijaya',
            'commission_eligible_to' => 'Andra Wijaya',
            'project_value' => 10000000,
            'commission_rate' => 10,
        ]);

        $this->actingAs($staff)->get(route('clients.projects.create', $client))
            ->assertOk()
            ->assertSee('Jadikan Proyek')
            ->assertSee('Website Kopi Nusa')
            ->assertSee('Website profil dan katalog.');

        $this->actingAs($staff)->post(route('clients.projects.store', $client), [
            'name' => 'Website Kopi Nusa Edisi Baru',
            'description' => 'Deskripsi yang disesuaikan sebelum simpan.',
            'status' => Project::STATUS_BERJALAN,
        ])->assertRedirect();

        $project = Project::where('name', 'Website Kopi Nusa Edisi Baru')->firstOrFail();

        $this->assertSame($client->id, $project->client_id);
        $this->assertTrue($project->is_conversion);
        $this->assertTrue($project->isReferralProject());
        // Komisi proyek baru terbentuk setelah nilai kontraknya diisi.
        $this->assertSame(0.0, $project->referralCommissionAmount());
        $project->update(['nilai_kontrak' => 12000000]);
        $this->assertSame(1200000.0, $project->fresh()->referralCommissionAmount());

        $this->actingAs($staff)->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('Website Kopi Nusa')
            ->assertSee('Lihat proyek')
            ->assertSee(route('projects.show', $project), false);

        $this->actingAs($staff)->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Dari Deal')
            ->assertSee('Referral')
            ->assertSee('Andra Wijaya');

        $this->actingAs($staff)->post(route('clients.projects.store', $client), [
            'name' => 'Proyek Duplikat',
            'status' => Project::STATUS_BERJALAN,
        ])->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('error');

        $this->assertSame(1, $client->projects()->where('is_conversion', true)->count());
    }

    public function test_client_that_is_not_deal_cannot_be_converted(): void
    {
        $staff = User::factory()->create();
        $client = Client::factory()->create([
            'name' => 'Masih Negosiasi',
            'status' => Client::STATUS_NEGOSIASI,
        ]);

        $this->actingAs($staff)->get(route('clients.projects.create', $client))
            ->assertRedirect(route('clients.show', $client))
            ->assertSessionHas('error');

        $this->actingAs($staff)->post(route('clients.projects.store', $client), [
            'name' => 'Tidak Boleh Dibuat',
            'status' => Project::STATUS_BERJALAN,
        ])->assertRedirect(route('clients.show', $client))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('projects', ['name' => 'Tidak Boleh Dibuat']);
    }

    public function test_prospective_fields_and_referral_contacts_never_leak_to_public_page(): void
    {
        $client = Client::factory()->referral()->deal()->create([
            'name' => 'Nadia Internal',
            'whatsapp' => '081299998888',
            'email' => 'nadia@internal.test',
            'prospective_project_name' => 'CALON-PROYEK-RAHASIA',
            'prospective_project_description' => 'DESKRIPSI-CALON-RAHASIA',
            'referred_by' => 'PERUJUK-RAHASIA',
            'commission_eligible_to' => 'KOMISI-RAHASIA',
        ]);

        $project = Project::factory()->create([
            'client_id' => $client->id,
            'public_enabled' => true,
            'name' => 'Proyek Publik',
        ]);

        $this->get(route('public.projects.show', $project->public_token))
            ->assertOk()
            ->assertSee('Proyek Publik')
            ->assertDontSee('CALON-PROYEK-RAHASIA')
            ->assertDontSee('DESKRIPSI-CALON-RAHASIA')
            ->assertDontSee('PERUJUK-RAHASIA')
            ->assertDontSee('KOMISI-RAHASIA')
            ->assertDontSee('081299998888');
    }
}
