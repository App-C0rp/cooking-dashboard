<?php

declare(strict_types=1);

namespace Modules\Recipe\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Enums\Difficulty;
use Modules\Recipe\Enums\Tag;
use Modules\Recipe\Models\Recipe;

/**
 * @extends Factory<Recipe>
 */
class RecipeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => ['ar' => fake()->words(3, true), 'en' => fake()->words(3, true)],
            'description' => ['ar' => fake()->sentence(), 'en' => fake()->sentence()],
            'cook_minutes' => fake()->numberBetween(5, 90),
            'servings' => fake()->numberBetween(1, 6),
            'difficulty' => fake()->randomElement(Difficulty::cases()),
            'cost' => fake()->randomFloat(2, 20, 300),
            'tags' => fake()->randomElements(Tag::cases(), 2),
            'steps' => [
                [
                    'text' => ['ar' => fake()->sentence(), 'en' => fake()->sentence()],
                    'tip' => null,
                    'timer_seconds' => fake()->numberBetween(60, 600),
                ],
            ],
            'is_free' => false,
            'status' => ContentStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => ContentStatus::Published]);
    }

    public function free(): static
    {
        return $this->state(['is_free' => true]);
    }
}
