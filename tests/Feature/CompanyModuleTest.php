<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Attendance;
use App\Models\Contract;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\AttentionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-06-10 08:30')); // Rabu
        $this->staff = User::factory()->create();
        $this->admin = User::factory()->director()->create();
    }

    private function leave(string $type, string $from, string $to): array
    {
        return ['type' => $type, 'start_date' => $from, 'end_date' => $to, 'reason' => 'Acara rahasia'];
    }

    public function test_attendance_is_recorded_once_and_can_close_after_midnight(): void
    {
        $this->actingAs($this->staff)->get(route('dashboard'))->assertOk()->assertSee('Masuk kantor');
        $this->post(route('attendances.store'), ['place' => 'bulan'])->assertSessionHasErrors('place');
        $this->post(route('attendances.store'), ['place' => 'remote'])->assertSessionHas('success');
        $this->post(route('attendances.store'), ['place' => 'kantor'])->assertSessionHas('error');
        $this->assertSame('remote', Attendance::sole()->place);
        $this->get(route('dashboard'))->assertSee('Selesai kerja');

        $this->travelTo(Carbon::parse('2026-06-11 00:15'));
        $this->patch(route('attendances.checkout'))->assertSessionHas('success');
        $this->patch(route('attendances.checkout'))->assertSessionHas('error');
        $this->assertSame('15 jam 45 menit', Attendance::sole()->duration_label);

        $this->travelTo(Carbon::parse('2026-06-11 09:00'));
        $this->post(route('attendances.store'), ['place' => 'kantor'])->assertSessionHas('success');
        $this->assertSame(2, Attendance::query()->count());

        // Absen pulang yang tidak sengaja tertekan bisa dibatalkan di hari yang sama.
        $this->patch(route('attendances.reopen'))->assertSessionHas('error');
        $this->patch(route('attendances.checkout'))->assertSessionHas('success');
        $this->get(route('dashboard'))->assertOk()->assertSee('Lanjut kerja');
        $this->patch(route('attendances.reopen'))->assertSessionHas('success');
        $this->get(route('dashboard'))->assertOk()->assertSee('Selesai kerja');
    }

    public function test_forgotten_checkout_does_not_block_the_next_day(): void
    {
        $this->actingAs($this->staff)->post(route('attendances.store'), ['place' => 'kantor']);
        $this->travelTo(Carbon::parse('2026-06-11 08:30'));

        $this->get(route('attendances.index'))->assertOk()->assertSee('Belum absen hari ini')->assertSee('Lupa absen pulang');
    }

    public function test_leave_counts_workdays_and_respects_quota_and_overlap(): void
    {
        Setting::write(['leave_quota' => 4]);
        $this->actingAs($this->staff);

        $this->post(route('leaves.store'), $this->leave('cuti', '2026-06-13', '2026-06-14'))->assertSessionHasErrors('start_date');
        $this->post(route('leaves.store'), $this->leave('cuti', '2026-06-12', '2026-06-16'))->assertSessionHasNoErrors();
        $this->assertSame(3, LeaveRequest::sole()->days);
        $this->assertSame(1, LeaveRequest::remainingFor($this->staff->id, 2026));

        $this->post(route('leaves.store'), $this->leave('izin', '2026-06-16', '2026-06-17'))->assertSessionHasErrors('start_date');
        $this->post(route('leaves.store'), $this->leave('cuti', '2026-07-01', '2026-07-02'))->assertSessionHasErrors('start_date');
        $this->post(route('leaves.store'), $this->leave('sakit', '2026-07-01', '2026-07-02'))->assertSessionHasNoErrors();
        $this->post(route('leaves.store'), $this->leave('izin', '2026-12-31', '2027-01-04'))->assertSessionHasErrors('start_date');
    }

    public function test_only_admin_decides_leave_and_team_sees_absence_without_the_reason(): void
    {
        $this->actingAs($this->staff)->post(route('leaves.store'), $this->leave('sakit', '2026-06-10', '2026-06-10'));
        $leave = LeaveRequest::sole();
        $this->patch(route('leaves.decide', $leave), ['status' => 'disetujui'])->assertForbidden();
        $this->actingAs(User::factory()->finance()->create())->patch(route('leaves.decide', $leave), ['status' => 'disetujui'])->assertForbidden();

        $this->assertSame(1, app(AttentionService::class)->for($this->admin)['tasks']->firstWhere('icon', 'sun')['count']);
        $this->actingAs($this->admin)->get(route('leaves.index'))->assertOk()->assertSee('Acara rahasia');
        $this->patch(route('leaves.decide', $leave), ['status' => 'ditolak'])->assertSessionHasErrors('decision_note');
        $this->patch(route('leaves.decide', $leave), ['status' => 'disetujui'])->assertSessionHasNoErrors();
        $this->get(route('attendances.index'))->assertOk()->assertSee('Rekap tim');

        $other = User::factory()->create();
        $this->actingAs($other)->get(route('attendances.index'))->assertOk()->assertSee('Tidak masuk')->assertDontSee('Sakit')->assertDontSee('Rekap tim');
        $this->get(route('leaves.index'))->assertDontSee('Acara rahasia');
        $this->delete(route('leaves.destroy', $leave))->assertForbidden();
        $this->actingAs($this->staff)->delete(route('leaves.destroy', $leave))->assertSessionHas('error');
        $this->assertModelExists($leave);
    }

    public function test_assets_keep_handover_history_and_hide_price_from_staff(): void
    {
        $payload = ['name' => 'MacBook', 'category' => 'Laptop', 'purchase_price' => 17500000, 'condition' => 'baik'];
        $this->actingAs($this->staff)->post(route('assets.store'), $payload)->assertForbidden();
        $this->actingAs($this->admin)->get(route('assets.create'))->assertOk();
        $this->post(route('assets.store'), $payload)->assertSessionHasNoErrors();
        $asset = Asset::sole();
        $this->assertSame('INVT-001', $asset->code);

        $this->post(route('assets.transfer', $asset), ['holder_id' => $this->staff->id, 'condition' => 'perlu_servis', 'note' => 'Baterai boros'])->assertSessionHasNoErrors();
        $this->assertSame(2, $asset->logs()->count());
        $this->put(route('assets.update', $asset), ['name' => 'MacBook Air', 'category' => 'Laptop'])->assertSessionHasNoErrors();
        $this->assertSame($this->staff->id, $asset->refresh()->holder_id);
        $asset->update(['purchase_price' => 17500000]);
        $this->get(route('assets.show', $asset))->assertSee('17.500.000');

        $this->actingAs($this->staff)->get(route('assets.show', $asset))->assertOk()->assertSee('Baterai boros')->assertDontSee('17.500.000')->assertDontSee('Serah terima atau');
        $this->get(route('assets.index', ['milik' => 1, 'q' => 'macbook']))->assertOk()->assertSee('INVT-001')->assertDontSee('17.500.000');
        $this->get(route('assets.edit', $asset))->assertForbidden();
        $this->getJson(route('search', ['q' => 'INVT-001']))->assertOk()->assertSee('MacBook Air')->assertDontSee('17500000');
    }

    public function test_contracts_are_private_and_remind_before_they_end(): void
    {
        Storage::fake('local');
        $payload = ['title' => 'Sewa kantor', 'party_type' => 'vendor', 'party_name' => 'Graha', 'start_date' => '2026-01-01', 'end_date' => '2026-07-10', 'file' => UploadedFile::fake()->create('sewa.pdf', 20, 'application/pdf')];
        $this->actingAs($this->admin)->post(route('contracts.store'), ['end_date' => '2025-01-01'] + $payload)->assertSessionHasErrors('end_date');
        $this->post(route('contracts.store'), $payload)->assertSessionHasNoErrors();
        $contract = Contract::sole();
        $this->assertSame(['KTR-2026-001', 'segera'], [$contract->number, $contract->display_status]);
        $this->assertSame(1, app(AttentionService::class)->for($this->admin)['tasks']->firstWhere('icon', 'file-text')['count']);

        $this->get(route('contracts.index', ['status' => 'segera']))->assertOk()->assertSee('Sewa kantor');
        $this->get(route('contracts.index', ['status' => 'aktif']))->assertOk()->assertDontSee('KTR-2026-001')->assertSee('Tidak ada kontrak');
        $this->get(route('contracts.show', $contract))->assertOk();
        $this->get(route('contracts.edit', $contract))->assertOk();
        $this->get(route('contracts.file', $contract))->assertOk();

        foreach (['contracts.show', 'contracts.edit', 'contracts.file'] as $route) {
            $this->actingAs($this->staff)->get(route($route, $contract))->assertForbidden();
        }
        $this->getJson(route('search', ['q' => 'Sewa kantor']))->assertOk()->assertDontSee('KTR-2026');

        $old = $contract->file_path;
        $this->actingAs($this->admin)->put(route('contracts.update', $contract), ['file' => UploadedFile::fake()->create('baru.pdf', 20, 'application/pdf')] + $payload)->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($old);
        $new = $contract->refresh()->file_path;
        Storage::disk('local')->assertExists($new);
        $this->delete(route('contracts.destroy', $contract));
        Storage::disk('local')->assertMissing($new);
    }
}
