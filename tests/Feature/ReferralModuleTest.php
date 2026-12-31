<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Relation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReferralModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pipeline_only_lists_referral_clients(): void
    {
        $staff = User::factory()->finance()->create();
        $relation = Relation::factory()->create(['full_name' => 'Rama Wijaya']);
        $referral = Client::factory()->referral()->create([
            'name' => 'Nadia Referral',
            'relation_id' => $relation->id,
            'project_value' => 20000000,
            'commission_rate' => 10,
        ]);
        Client::factory()->create(['name' => 'Budi Direct']);

        $this->actingAs($staff)
            ->get(route('referrals.index'))
            ->assertOk()
            ->assertSee('Nadia Referral')
            ->assertSee($referral->referral_code)
            ->assertSee('Rama Wijaya')
            ->assertDontSee('Budi Direct');
    }

    public function test_commission_can_be_marked_paid_with_proof_and_downloaded(): void
    {
        Storage::fake('local');

        $staff = User::factory()->finance()->create();
        $client = Client::factory()->referral()->create([
            'project_value' => 25000000,
            'commission_rate' => 10,
            'commission_status' => Client::COMMISSION_BELUM,
        ]);

        $this->actingAs($staff)
            ->put(route('referrals.update', $client), [
                'commission_status' => Client::COMMISSION_SUDAH,
                'commission_paid_date' => '2026-12-09',
                'project_value' => 25000000,
                'commission_rate' => 10,
                'commission_proof' => UploadedFile::fake()->image('bukti-komisi.jpg'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $client->refresh();

        $this->assertSame(Client::COMMISSION_SUDAH, $client->commission_status);
        $this->assertSame('2026-12-09', $client->commission_paid_date->toDateString());
        $this->assertNotNull($client->commission_proof_path);
        Storage::disk('local')->assertExists($client->commission_proof_path);

        $this->actingAs($staff)
            ->get(route('referrals.proof', $client))
            ->assertOk()
            ->assertDownload('bukti-komisi-'.$client->referral_code.'.jpg');
    }

    public function test_marking_commission_unpaid_clears_the_paid_date(): void
    {
        $staff = User::factory()->finance()->create();
        $client = Client::factory()->referral()->create([
            'commission_status' => Client::COMMISSION_SUDAH,
            'commission_paid_date' => now(),
        ]);

        $this->actingAs($staff)
            ->put(route('referrals.update', $client), [
                'commission_status' => Client::COMMISSION_BELUM,
                'commission_paid_date' => '2026-12-09',
                'project_value' => 10000000,
                'commission_rate' => 10,
            ])
            ->assertRedirect();

        $client->refresh();

        $this->assertSame(Client::COMMISSION_BELUM, $client->commission_status);
        $this->assertNull($client->commission_paid_date);
    }

    public function test_invalid_commission_proof_reopens_the_editor_with_an_inline_error(): void
    {
        $staff = User::factory()->finance()->create();
        $client = Client::factory()->referral()->create();

        $this->actingAs($staff)
            ->from(route('referrals.index'))
            ->followingRedirects()
            ->put(route('referrals.update', $client), [
                'client_id' => $client->id,
                'commission_status' => Client::COMMISSION_BELUM,
                'commission_proof' => UploadedFile::fake()->create('bukti.txt', 10, 'text/plain'),
            ])
            ->assertOk()
            ->assertSee('Bukti komisi harus berupa JPG, PNG, atau PDF.')
            ->assertSee('x-data="{ openId: '.$client->id.' }"', false);
    }

    public function test_non_referral_clients_are_hidden_from_referral_actions(): void
    {
        $staff = User::factory()->finance()->create();
        $client = Client::factory()->create();

        $this->actingAs($staff)->get(route('referrals.slip', $client))->assertNotFound();

        $this->actingAs($staff)
            ->put(route('referrals.update', $client), [
                'commission_status' => Client::COMMISSION_SUDAH,
            ])
            ->assertNotFound();
    }

    public function test_referral_slip_renders_commission_details(): void
    {
        $staff = User::factory()->finance()->create();
        $relation = Relation::factory()->create(['full_name' => 'Rama Wijaya']);
        $client = Client::factory()->referral()->create([
            'name' => 'Nadia Kusuma',
            'relation_id' => $relation->id,
            'project_value' => 45000000,
            'commission_rate' => 10,
            'commission_status' => Client::COMMISSION_SUDAH,
            'commission_paid_date' => '2026-12-09',
        ]);

        $this->actingAs($staff)
            ->get(route('referrals.slip', $client))
            ->assertOk()
            ->assertSee($client->referral_code)
            ->assertSee('Nadia Kusuma')
            ->assertSee('Rama Wijaya')
            ->assertSee('Rp 4.500.000');
    }

    public function test_referral_export_contains_pipeline_columns(): void
    {
        $staff = User::factory()->finance()->create();
        $client = Client::factory()->referral()->create([
            'name' => 'Nadia Kusuma',
            'project_value' => 15000000,
        ]);

        $response = $this->actingAs($staff)->get(route('referrals.export'))->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('Kode Referral', $content);
        $this->assertStringContainsString('Nominal Komisi', $content);
        $this->assertStringContainsString('Nadia Kusuma', $content);
        $this->assertStringContainsString($client->referral_code, $content);
    }

    public function test_client_can_be_linked_to_a_relation_and_receives_a_referral_code(): void
    {
        $staff = User::factory()->finance()->create();
        $relation = Relation::factory()->create(['full_name' => 'Rama Wijaya']);

        $this->actingAs($staff)
            ->post(route('clients.store'), [
                'name' => 'Nadia Kusuma',
                'company' => 'Nusantara Digital',
                'source' => Client::SOURCE_REFERRAL,
                'status' => Client::STATUS_BARU,
                'relation_id' => $relation->id,
                'commission_rate' => 10,
                'commission_status' => Client::COMMISSION_BELUM,
                'project_value' => 30000000,
            ])
            ->assertRedirect();

        $client = Client::where('name', 'Nadia Kusuma')->firstOrFail();

        $this->assertSame($relation->id, $client->relation_id);
        $this->assertSame('Rama Wijaya', $client->referred_by);
        $this->assertSame('Rama Wijaya', $client->commission_eligible_to);
        $this->assertSame('REF-'.now()->format('Y').'-001', $client->referral_code);
        $this->assertSame(3000000.0, $client->commissionAmount());
    }

    public function test_switching_a_client_to_direct_clears_referral_data(): void
    {
        $staff = User::factory()->create();
        $relation = Relation::factory()->create();
        $client = Client::factory()->referral()->create([
            'relation_id' => $relation->id,
            'commission_status' => Client::COMMISSION_SUDAH,
            'commission_paid_date' => now(),
        ]);

        $this->actingAs($staff)
            ->put(route('clients.update', $client), [
                'name' => $client->name,
                'source' => Client::SOURCE_DIRECT,
                'status' => Client::STATUS_BARU,
            ])
            ->assertRedirect(route('clients.show', $client));

        $client->refresh();

        $this->assertNull($client->relation_id);
        $this->assertNull($client->referral_code);
        $this->assertNull($client->referred_by);
        $this->assertNull($client->commission_eligible_to);
        $this->assertNull($client->commission_rate);
        $this->assertNull($client->commission_status);
        $this->assertNull($client->commission_paid_date);
    }
}
