<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_access_user_management(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->get(route('users.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('users.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('users.store'), [])->assertForbidden();
    }

    public function test_director_can_create_user_with_employee_code_and_hashed_password(): void
    {
        $director = User::factory()->director()->create();

        $this->actingAs($director)->post(route('users.store'), [
            'employee_code' => 'kry-010',
            'name' => 'Anggota Baru',
            'email' => 'anggota@gercep.id',
            'role' => User::ROLE_STAFF,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $user = User::where('employee_code', 'KRY-010')->firstOrFail();

        $this->assertSame('anggota@gercep.id', $user->email);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('password-baru', $user->password));
    }

    public function test_employee_code_format_and_uniqueness_are_validated(): void
    {
        $director = User::factory()->director()->create();
        User::factory()->create(['employee_code' => 'KRY-020']);

        $this->actingAs($director)->post(route('users.store'), [
            'employee_code' => 'SALAH',
            'name' => 'Format Salah',
            'email' => 'salah@gercep.id',
            'role' => User::ROLE_STAFF,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'is_active' => '1',
        ])->assertSessionHasErrors('employee_code');

        $this->actingAs($director)->post(route('users.store'), [
            'employee_code' => 'KRY-020',
            'name' => 'Duplikat',
            'email' => 'duplikat@gercep.id',
            'role' => User::ROLE_STAFF,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'is_active' => '1',
        ])->assertSessionHasErrors('employee_code');
    }

    public function test_director_can_reset_another_users_password(): void
    {
        $director = User::factory()->director()->create();
        $staff = User::factory()->create(['password' => 'password-lama']);

        $this->actingAs($director)->post(route('users.reset-password', $staff), [
            'password' => 'password-baru-sekali',
            'password_confirmation' => 'password-baru-sekali',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('password-baru-sekali', $staff->fresh()->password));
    }

    public function test_director_cannot_demote_or_deactivate_their_own_account(): void
    {
        $director = User::factory()->director()->create();

        $this->actingAs($director)->put(route('users.update', $director), [
            'employee_code' => $director->employee_code,
            'name' => $director->name,
            'email' => $director->email,
            'role' => User::ROLE_STAFF,
            'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_DIRECTOR, $director->fresh()->role);
    }

    public function test_at_least_one_active_director_must_remain(): void
    {
        $director = User::factory()->director()->create();
        $other = User::factory()->director()->create();

        $this->actingAs($director)->put(route('users.update', $other), [
            'employee_code' => $other->employee_code,
            'name' => $other->name,
            'email' => $other->email,
            'role' => User::ROLE_STAFF,
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $this->assertSame(User::ROLE_STAFF, $other->fresh()->role);
    }

    public function test_superadmin_can_access_user_management_and_see_all_accounts(): void
    {
        $superadmin = User::factory()->superadmin()->create(['employee_code' => 'SUP-100']);
        $director = User::factory()->director()->create(['employee_code' => 'DIR-100']);
        $staff = User::factory()->create(['employee_code' => 'KRY-100']);

        $this->actingAs($superadmin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('SUP-100')
            ->assertSee('DIR-100')
            ->assertSee('KRY-100');
    }

    public function test_director_cannot_see_or_manage_superadmin_accounts(): void
    {
        $director = User::factory()->director()->create(['employee_code' => 'DIR-101']);
        $superadmin = User::factory()->superadmin()->create([
            'employee_code' => 'SUP-101',
            'name' => 'Super Admin Rahasia',
        ]);
        $payload = [
            'employee_code' => $superadmin->employee_code,
            'name' => $superadmin->name,
            'email' => $superadmin->email,
            'role' => User::ROLE_SUPERADMIN,
            'is_active' => '1',
        ];

        $this->actingAs($director)
            ->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('SUP-101')
            ->assertDontSee('Super Admin Rahasia');

        $this->actingAs($director)->get(route('users.edit', $superadmin))->assertForbidden();
        $this->actingAs($director)->put(route('users.update', $superadmin), $payload)->assertForbidden();
        $this->actingAs($director)->post(route('users.reset-password', $superadmin), [
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertForbidden();
    }

    public function test_director_cannot_create_or_promote_superadmin(): void
    {
        $director = User::factory()->director()->create();
        $staff = User::factory()->create(['employee_code' => 'KRY-102']);

        $this->actingAs($director)->post(route('users.store'), [
            'employee_code' => 'SUP-102',
            'name' => 'Superadmin Baru',
            'email' => 'superadmin-baru@gercep.id',
            'role' => User::ROLE_SUPERADMIN,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['employee_code' => 'SUP-102']);

        $this->actingAs($director)->put(route('users.update', $staff), [
            'employee_code' => $staff->employee_code,
            'name' => $staff->name,
            'email' => $staff->email,
            'role' => User::ROLE_SUPERADMIN,
            'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_STAFF, $staff->fresh()->role);
    }

    public function test_superadmin_can_create_and_manage_another_superadmin(): void
    {
        $superadmin = User::factory()->superadmin()->create(['employee_code' => 'SUP-103']);
        $other = User::factory()->superadmin()->create(['employee_code' => 'SUP-104']);

        $this->actingAs($superadmin)->post(route('users.store'), [
            'employee_code' => 'SUP-105',
            'name' => 'Superadmin Ketiga',
            'email' => 'superadmin-ketiga@gercep.id',
            'role' => User::ROLE_SUPERADMIN,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'employee_code' => 'SUP-105',
            'role' => User::ROLE_SUPERADMIN,
        ]);

        $this->actingAs($superadmin)->put(route('users.update', $other), [
            'employee_code' => $other->employee_code,
            'name' => 'Superadmin Diperbarui',
            'email' => $other->email,
            'role' => User::ROLE_SUPERADMIN,
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $this->assertSame('Superadmin Diperbarui', $other->fresh()->name);

        $this->actingAs($superadmin)->post(route('users.reset-password', $other), [
            'password' => 'password-superadmin-baru',
            'password_confirmation' => 'password-superadmin-baru',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('password-superadmin-baru', $other->fresh()->password));
    }

    public function test_superadmin_cannot_demote_or_deactivate_their_own_account(): void
    {
        $superadmin = User::factory()->superadmin()->create(['employee_code' => 'SUP-106']);

        $this->actingAs($superadmin)->put(route('users.update', $superadmin), [
            'employee_code' => $superadmin->employee_code,
            'name' => $superadmin->name,
            'email' => $superadmin->email,
            'role' => User::ROLE_STAFF,
            'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->actingAs($superadmin)->put(route('users.update', $superadmin), [
            'employee_code' => $superadmin->employee_code,
            'name' => $superadmin->name,
            'email' => $superadmin->email,
            'role' => User::ROLE_SUPERADMIN,
            'is_active' => '0',
        ])->assertSessionHasErrors('is_active');

        $superadmin->refresh();

        $this->assertSame(User::ROLE_SUPERADMIN, $superadmin->role);
        $this->assertTrue($superadmin->is_active);
    }

    public function test_at_least_one_active_superadmin_must_remain(): void
    {
        $inactiveSuperadmin = User::factory()->superadmin()->inactive()->create(['employee_code' => 'SUP-107']);
        $target = User::factory()->superadmin()->create(['employee_code' => 'SUP-108']);

        $this->actingAs($inactiveSuperadmin)->put(route('users.update', $target), [
            'employee_code' => $target->employee_code,
            'name' => $target->name,
            'email' => $target->email,
            'role' => User::ROLE_STAFF,
            'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_SUPERADMIN, $target->fresh()->role);
    }

    public function test_existing_active_director_rule_still_applies_to_superadmin_actions(): void
    {
        $superadmin = User::factory()->superadmin()->create(['employee_code' => 'SUP-109']);
        $director = User::factory()->director()->create(['employee_code' => 'DIR-109']);

        $this->actingAs($superadmin)->put(route('users.update', $director), [
            'employee_code' => $director->employee_code,
            'name' => $director->name,
            'email' => $director->email,
            'role' => User::ROLE_SUPERADMIN,
            'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_DIRECTOR, $director->fresh()->role);
    }

    public function test_only_superadmin_can_have_delete_policy_for_superadmin_accounts(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $otherSuperadmin = User::factory()->superadmin()->create();
        $director = User::factory()->director()->create();

        $this->assertTrue(Gate::forUser($superadmin)->allows('delete', $otherSuperadmin));
        $this->assertFalse(Gate::forUser($superadmin)->allows('delete', $superadmin));
        $this->assertFalse(Gate::forUser($director)->allows('delete', $otherSuperadmin));
    }
}
