<?php

namespace Database\Factories;

use App\Enums\IdeaState;
use App\Enums\ProgressStatus;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Idea>
 */
class IdeaFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(6);

        return [
            'author_id' => User::factory(),
            'client_token' => (string) Str::uuid(),
            'title' => Str::limit($title, 95),
            'slug' => Str::slug($title),
            'problem' => fake()->paragraph(3),
            'solution' => fake()->paragraph(4),
            'audience' => fake()->sentence(8),
            'state' => IdeaState::Draft,
            'progress_status' => ProgressStatus::SeekingFeedback,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'state' => IdeaState::Published,
            'published_at' => now(),
        ]);
    }

    public function shipped(): static
    {
        return $this->published()->state(fn () => [
            'progress_status' => ProgressStatus::Shipped,
            'product_url' => 'https://example.com/san-pham',
        ]);
    }

    public function claimed(): static
    {
        return $this->published()->state(fn () => [
            'progress_status' => ProgressStatus::Claimed,
        ]);
    }

    public function hidden(): static
    {
        return $this->published()->state(fn () => ['state' => IdeaState::Hidden]);
    }
}
