<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
