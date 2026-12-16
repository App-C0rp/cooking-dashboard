<?php

declare(strict_types=1);

namespace Modules\Explore\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Explore\Models\DailyIdea;
use Modules\Recipe\Models\Recipe;

/**
 * @extends Factory<DailyIdea>
 */
class DailyIdeaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('-1 year', '-1 day')->format('Y-m-d'),
            'recipe_id' => Recipe::factory()->published(),
            'reason' => ['ar' => fake()->sentence(), 'en' => fake()->sentence()],
        ];
    }

    public function today(): static
    {
        return $this->state(['date' => DailyIdea::today()]);
    }
}
