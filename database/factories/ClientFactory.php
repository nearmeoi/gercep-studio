<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'company' => fake()->company(),
            'whatsapp' => '08'.fake()->numerify('##########'),
            'email' => fake()->unique()->safeEmail(),
            'needs_notes' => fake()->sentence(12),
            'source' => Client::SOURCE_DIRECT,
            'status' => Client::STATUS_BARU,
            'next_follow_up_date' => null,
        ];
    }

    public function referral(): static
    {
        return $this->state(fn () => [
            'source' => Client::SOURCE_REFERRAL,
            'referred_by' => fake()->name(),
            'commission_eligible_to' => fake()->name(),
            'commission_rate' => 10,
            'commission_status' => Client::COMMISSION_BELUM,
            'project_value' => 10000000,
        ]);
    }

    public function deal(): static
    {
        return $this->state(fn () => [
            'status' => Client::STATUS_DEAL,
        ]);
    }
}
