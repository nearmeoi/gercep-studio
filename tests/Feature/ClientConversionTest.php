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

    public function test_prospective_fields_and_referral_contacts_never_leak_to_public_page(): void
    {
        $client = Client::factory()->referral()->deal()->create([
            'name' => 'Nadia Internal',
            'whatsapp' => '081299998888',
            'email' => 'nadia@internal.test',
            'needs_notes' => 'DESKRIPSI-CALON-RAHASIA',
            'referred_by' => 'PERUJUK-RAHASIA',
            'commission_eligible_to' => 'KOMISI-RAHASIA',
        ]);

        $client->quotes()->create(['title' => 'CALON-PROYEK-RAHASIA', 'issue_date' => today(), 'items' => []]);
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
