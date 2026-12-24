<?php

declare(strict_types=1);

namespace Modules\Recipe\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Recipe\Models\DishType;

/**
 * @extends Factory<DishType>
 */
class DishTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['ar' => fake()->unique()->word(), 'en' => fake()->word()],
        ];
    }
}
