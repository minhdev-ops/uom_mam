<?php

namespace Database\Factories;

use App\Models\Idea;
use App\Models\IdeaFork;
use App\Models\IdeaRevision;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IdeaFork>
 */
class IdeaForkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'child_idea_id' => Idea::factory(),
            'parent_idea_id' => Idea::factory()->published(),
            'root_idea_id' => fn (array $attributes) => $attributes['parent_idea_id'],
            'source_revision_id' => IdeaRevision::factory(),
            'forked_by' => User::factory(),
            'depth' => 1,
            'change_summary' => fake()->sentence(10),
            'published_at' => null,
        ];
    }
}
