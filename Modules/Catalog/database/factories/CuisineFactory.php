<?php

declare(strict_types=1);

namespace Modules\Catalog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Catalog\Models\Cuisine;

/**
 * @extends Factory<Cuisine>
 */
class CuisineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['ar' => fake()->words(2, true), 'en' => fake()->words(2, true)],
            'tagline' => ['ar' => fake()->sentence(3), 'en' => fake()->sentence(3)],
            'description' => ['ar' => fake()->sentence(), 'en' => fake()->sentence()],
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }
}
