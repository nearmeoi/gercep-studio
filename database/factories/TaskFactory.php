<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'title' => fake()->sentence(5),
            'phase' => array_key_first(Project::PHASES),
            'assignee_id' => null,
            'status' => Task::STATUS_BELUM,
            'due_date' => today()->addWeek(),
            'sort_order' => 0,
        ];
    }

    public function done(): static
    {
        return $this->state(fn () => [
            'status' => Task::STATUS_DONE,
            'completed_at' => now(),
        ]);
    }

    public function blocked(): static
    {
        return $this->state(fn () => [
            'status' => Task::STATUS_TERHAMBAT,
        ]);
    }
}
