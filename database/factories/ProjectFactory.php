<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'goal' => fake()->sentence(),
            'in_scope' => fake()->sentence(),
            'out_of_scope' => fake()->sentence(),
            'start_date' => today()->subWeek(),
            'deadline' => today()->addMonth(),
            'status' => Project::STATUS_BERJALAN,
            'progress_percent' => 0,
            'public_enabled' => false,
            'is_conversion' => false,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => Project::STATUS_SELESAI,
            'progress_percent' => 100,
        ]);
    }

    public function converted(): static
    {
        return $this->state(fn () => [
            'is_conversion' => true,
        ]);
    }
}
