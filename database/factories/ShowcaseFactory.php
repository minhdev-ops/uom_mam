<?php

namespace Database\Factories;

use App\Models\Showcase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Showcase>
 */
class ShowcaseFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(4);

        return [
            'author_id' => User::factory(),
            'title' => Str::limit($title, 90),
            'slug' => Str::slug($title),
            'description' => fake()->paragraph(2),
            'platform' => fake()->randomElement(['web', 'mobile', 'khac']),
            'url' => 'https://example.com/'.Str::random(8),
            'state' => 'published',
            'published_at' => now(),
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['state' => 'hidden']);
    }
}
