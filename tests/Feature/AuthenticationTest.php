<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('clients.index'))->assertRedirect(route('login'));
        $this->get(route('projects.index'))->assertRedirect(route('login'));
    }

    public function test_login_page_shows_google_and_employee_code_form(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSeeInOrder([
            'Masuk ke akun Anda',
            'Login dengan Google',
            'id="employee_code"',
        ], false);
        $response->assertSee('Masuk');
        $response->assertSee('GercepTech 2026');
    }

    public function test_google_button_stays_visible_and_explains_when_not_configured(): void
    {
        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login dengan Google')
            ->assertSee('Login Google belum tersedia');

        $this->get(route('auth.google'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('info');
    }

    public function test_user_can_login_with_employee_code_and_password(): void
    {
        $user = User::factory()->create([
            'employee_code' => 'KRY-101',
            'password' => 'secret-password',
        ]);

        $this->post(route('login.store'), [
            'employee_code' => 'kry-101',
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_authenticated_user_is_sent_to_the_dashboard_instead_of_the_login_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_email_cannot_be_used_as_login_identifier(): void
    {
        $user = User::factory()->create([
            'employee_code' => 'KRY-102',
            'email' => 'a@b.co',
            'password' => 'secret-password',
        ]);

        $this->post(route('login.store'), [
            'employee_code' => 'a@b.co',
            'password' => 'secret-password',
        ])->assertSessionHasErrors('employee_code');

        $this->assertGuest();
    }

    public function test_inactive_users_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'employee_code' => 'KRY-103',
            'password' => 'secret-password',
        ]);

        $this->post(route('login.store'), [
            'employee_code' => 'KRY-103',
            'password' => 'secret-password',
        ])->assertSessionHasErrors('employee_code');

        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create([
            'employee_code' => 'KRY-104',
            'password' => 'secret-password',
        ]);

        $this->post(route('login.store'), [
            'employee_code' => 'KRY-104',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('employee_code');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_self_registration_is_not_available(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
