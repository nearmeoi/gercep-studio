<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FollowUp;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_a_client(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->post(route('clients.store'), [
                'name' => 'Dewi Lestari',
                'company' => 'Toko Dewi',
                'whatsapp' => '081234567890',
                'email' => 'dewi@example.com',
                'needs_notes' => 'Butuh website katalog.',
                'source' => Client::SOURCE_DIRECT,
                'status' => Client::STATUS_BARU,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('clients', [
            'name' => 'Dewi Lestari',
            'company' => 'Toko Dewi',
            'created_by' => $staff->id,
        ]);
    }

    public function test_referral_commission_is_ten_percent_of_project_value(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->post(route('clients.store'), [
            'name' => 'Nadia Kusuma',
            'company' => 'Kopi Nusa',
            'whatsapp' => '081200000001',
            'source' => Client::SOURCE_REFERRAL,
            'status' => Client::STATUS_DEAL,
            'referred_by' => 'Andra Wijaya',
            'commission_eligible_to' => 'Andra Wijaya',
            'commission_rate' => 10,
            'commission_status' => Client::COMMISSION_BELUM,
            'project_value' => 10000000,
        ])->assertRedirect();

        $client = Client::where('name', 'Nadia Kusuma')->firstOrFail();

        $this->assertSame(1000000.0, $client->commissionAmount());
        $this->assertSame('10.00', $client->commission_rate);
    }

    public function test_follow_up_updates_status_and_next_follow_up_date(): void
    {
        $staff = User::factory()->create();
        $client = Client::factory()->create([
            'status' => Client::STATUS_BARU,
            'next_follow_up_date' => today()->addWeek(),
        ]);

        $this->actingAs($staff)->post(route('clients.follow-ups.store', $client), [
            'follow_up_date' => today()->format('Y-m-d'),
            'note' => 'Sudah dihubungi via WhatsApp, minta proposal.',
            'next_follow_up_date' => today()->addDays(3)->format('Y-m-d'),
            'interest' => 'hangat',
        ])->assertRedirect(route('clients.show', $client));

        $this->assertDatabaseHas('follow_ups', [
            'client_id' => $client->id,
            'note' => 'Sudah dihubungi via WhatsApp, minta proposal.',
            'interest' => 'hangat',
            'user_id' => $staff->id,
        ]);

        $client->refresh();
        $this->assertSame(Client::STATUS_DIHUBUNGI, $client->status);
        $this->assertSame('hangat', $client->interest);
        $this->assertTrue($client->next_follow_up_date->isSameDay(today()->addDays(3)));
    }

    public function test_overdue_follow_up_filter_and_dashboard_count(): void
    {
        $staff = User::factory()->create();
        $overdue = Client::factory()->create([
            'next_follow_up_date' => today()->subDays(2),
            'status' => Client::STATUS_NEGOSIASI,
        ]);
        Client::factory()->create([
            'next_follow_up_date' => today()->addDays(2),
            'status' => Client::STATUS_BARU,
        ]);
        Client::factory()->create([
            'name' => 'Klien Tidak Tertarik',
            'next_follow_up_date' => today()->subDays(5),
            'status' => Client::STATUS_GAGAL,
        ]);

        $this->actingAs($staff)
            ->get(route('clients.index', ['overdue' => 1]))
            ->assertOk()
            ->assertSee($overdue->name)
            ->assertDontSee('Klien Tidak Tertarik');

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Follow-up terlambat');
    }

    public function test_search_and_interest_filters_work(): void
    {
        $staff = User::factory()->create();
        Client::factory()->create(['name' => 'Fajar Ramadhan', 'interest' => 'panas']);
        Client::factory()->create(['name' => 'Intan Permata', 'interest' => 'dingin']);

        $this->actingAs($staff)
            ->get(route('clients.index', ['q' => 'Fajar']))
            ->assertOk()
            ->assertSee('Fajar Ramadhan')
            ->assertDontSee('Intan Permata');

        $this->actingAs($staff)
            ->get(route('clients.index', ['interest' => 'dingin']))
            ->assertOk()
            ->assertSee('Intan Permata')
            ->assertDontSee('Fajar Ramadhan');
    }

    public function test_staff_cannot_delete_clients_but_director_can(): void
    {
        $staff = User::factory()->create();
        $director = User::factory()->director()->create();
        $client = Client::factory()->create();

        $this->actingAs($staff)
            ->delete(route('clients.destroy', $client))
            ->assertForbidden();

        $this->assertDatabaseHas('clients', ['id' => $client->id]);

        $this->actingAs($director)
            ->delete(route('clients.destroy', $client))
            ->assertRedirect(route('clients.index'));

        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
    }

    public function test_client_with_projects_cannot_be_deleted(): void
    {
        $director = User::factory()->director()->create();
        $client = Client::factory()->create();
        Project::factory()->create(['client_id' => $client->id]);

        $this->actingAs($director)
            ->delete(route('clients.destroy', $client))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }

    public function test_client_detail_shows_follow_up_history_and_linked_projects(): void
    {
        $staff = User::factory()->create();
        $client = Client::factory()->create(['name' => 'Klien Detail']);
        FollowUp::factory()->create([
            'client_id' => $client->id,
            'user_id' => $staff->id,
            'note' => 'Catatan follow-up penting.',
        ]);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'name' => 'Proyek Terhubung',
        ]);
        $project->members()->attach($staff);
        Project::factory()->create([
            'client_id' => $client->id,
            'name' => 'Proyek Tim Lain',
        ]);

        $this->actingAs($staff)
            ->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('Catatan follow-up penting.')
            ->assertSee('Proyek Terhubung')
            ->assertDontSee('Proyek Tim Lain')
            ->assertSee('1 proyek lain dikerjakan anggota tim lain.');
    }
}
