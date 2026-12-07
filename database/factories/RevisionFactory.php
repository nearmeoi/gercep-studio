<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Revision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Revision>
 */
class RevisionFactory extends Factory
{
    protected $model = Revision::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'number' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'phase' => array_key_first(Project::PHASES),
            'task_id' => null,
            'status' => Revision::STATUS_DIAJUKAN,
            'submitted_at' => now(),
            'response_note' => null,
            'responded_by' => null,
            'responded_at' => null,
        ];
    }

    public function selesai(): static
    {
        return $this->state(fn () => [
            'status' => Revision::STATUS_SELESAI,
            'responded_at' => now(),
        ]);
    }

    public function diproses(): static
    {
        return $this->state(fn () => [
            'status' => Revision::STATUS_DIPROSES,
            'responded_at' => now(),
        ]);
    }
}
