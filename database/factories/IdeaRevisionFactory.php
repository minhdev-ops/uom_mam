<?php

namespace Database\Factories;

use App\Models\Idea;
use App\Models\IdeaRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IdeaRevision>
 */
class IdeaRevisionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'idea_id' => Idea::factory(),
            'version' => 1,
            'title' => fake()->sentence(6),
            'problem' => fake()->paragraph(3),
            'solution' => fake()->paragraph(4),
            'audience' => fake()->sentence(8),
        ];
    }
}
