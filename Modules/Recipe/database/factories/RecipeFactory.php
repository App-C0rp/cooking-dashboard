<?php

declare(strict_types=1);

namespace Modules\Recipe\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Enums\Difficulty;
use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Meal;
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
            'dish_type_id' => DishType::factory(),
            'title' => ['ar' => fake()->words(3, true), 'en' => fake()->words(3, true)],
            'description' => ['ar' => fake()->sentence(), 'en' => fake()->sentence()],
            'cook_minutes' => fake()->numberBetween(5, 90),
            'difficulty' => fake()->randomElement(Difficulty::cases()),
            'cost_per_person' => fake()->randomFloat(2, 5, 100),
            'steps' => [
                [
                    'text' => ['ar' => fake()->sentence(), 'en' => fake()->sentence()],
                    'timer_seconds' => fake()->numberBetween(60, 600),
                ],
            ],
            'is_free' => false,
            'status' => ContentStatus::Draft,
        ];
    }

    /**
     * Every saved recipe has a meal: one is attached unless the test attached its own.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Recipe $recipe): void {
            if ($recipe->meals()->exists()) {
                return;
            }

            $recipe->meals()->attach(Meal::factory()->create());
        });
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
