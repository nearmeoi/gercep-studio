<?php

namespace Database\Factories;

use App\Models\InteractionLog;
use App\Models\Relation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InteractionLog>
 */
class InteractionLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'relation_id' => Relation::factory(),
            'user_id' => User::factory(),
            'interaction_date' => now()->subDays(2),
            'interaction_type' => fake()->randomElement(InteractionLog::TYPES),
            'summary' => fake()->sentence(14),
            'next_followup_date' => now()->addDays(21),
        ];
    }
}
