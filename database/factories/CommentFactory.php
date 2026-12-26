<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'idea_id' => Idea::factory(),
            'user_id' => User::factory(),
            'parent_id' => null,
            'type' => fake()->randomElement(['suggestion', 'flaw']),
            'body' => fake()->paragraph(2),
            'client_token' => (string) Str::uuid(),
        ];
    }

    public function reply(Comment $parent): static
    {
        return $this->state(fn () => [
            'idea_id' => $parent->idea_id,
            'parent_id' => $parent->id,
            'type' => null,
        ]);
    }

    public function flaw(): static
    {
        return $this->state(fn () => ['type' => 'flaw']);
    }
}
