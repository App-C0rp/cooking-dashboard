<?php

declare(strict_types=1);

namespace Modules\Recipe\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Recipe\Enums\Unit;
use Modules\Recipe\Models\Recipe;
use Modules\Recipe\Models\RecipeIngredient;

/**
 * @extends Factory<RecipeIngredient>
 */
class RecipeIngredientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recipe_id' => Recipe::factory(),
            'text' => ['ar' => fake()->word(), 'en' => fake()->word()],
            'quantity' => fake()->randomFloat(2, 1, 500),
            'unit' => fake()->randomElement(Unit::cases()),
            'sort_order' => 0,
        ];
    }
}
