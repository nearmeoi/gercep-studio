<?php

namespace Database\Factories;

use App\Models\Relation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Relation>
 */
class RelationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'nickname' => fake()->firstName(),
            'company' => fake()->company(),
            'position' => fake()->jobTitle(),
            'industry_expertise' => fake()->randomElement(['Manufaktur', 'F&B', 'Teknologi', 'Pendidikan', 'Kesehatan']),
            'whatsapp_number' => '0812'.fake()->numerify('########'),
            'email_linkedin' => fake()->unique()->safeEmail(),
            'introduction_source' => fake()->randomElement(Relation::INTRODUCTION_SOURCES),
            'relation_category' => fake()->randomElement(Relation::CATEGORIES),
            'identified_needs' => fake()->sentence(10),
            'closeness_level' => fake()->randomElement(Relation::CLOSENESS_LEVELS),
            'last_interaction_date' => null,
            'last_interaction_type' => null,
            'next_followup_date' => now()->addDays(14),
            'followup_status' => fake()->randomElement(Relation::FOLLOWUP_STATUSES),
            'personal_notes' => fake()->sentence(8),
        ];
    }
}
