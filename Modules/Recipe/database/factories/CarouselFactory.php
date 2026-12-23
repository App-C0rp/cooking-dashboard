<?php

declare(strict_types=1);

namespace Modules\Recipe\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Recipe\Models\Carousel;

/**
 * @extends Factory<Carousel>
 */
class CarouselFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('now', '+60 days')->format('Y-m-d'),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
