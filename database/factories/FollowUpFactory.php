<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\FollowUp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FollowUp>
 */
class FollowUpFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'user_id' => null,
            'follow_up_date' => today()->subDay(),
            'note' => fake()->sentence(14),
            'next_follow_up_date' => null,
            'status' => Client::STATUS_DIHUBUNGI,
        ];
    }
}
