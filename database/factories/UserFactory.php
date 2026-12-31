<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            // Keep generated codes clear of fixed fixture codes used by feature tests.
            'employee_code' => 'KRY-'.str_pad((string) fake()->unique()->numberBetween(500, 999), 3, '0', STR_PAD_LEFT),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => User::ROLE_STAFF,
            'is_active' => true,
            'tutorial_completed_at' => now(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function superadmin(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_SUPERADMIN,
        ]);
    }

    public function director(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_DIRECTOR,
        ]);
    }

    public function finance(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_FINANCE,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }

    public function tutorialIncomplete(): static
    {
        return $this->state(fn () => [
            'tutorial_completed_at' => null,
            'tutorial_step' => null,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => [
            'email_verified_at' => null,
        ]);
    }
}
