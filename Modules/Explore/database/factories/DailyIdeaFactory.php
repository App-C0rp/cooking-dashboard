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
    private const int PAST_DAYS = 365;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => now()->subDays(fake()->unique()->numberBetween(1, self::PAST_DAYS))->toDateString(),
            'recipe_id' => Recipe::factory()->published(),
            'reason' => ['ar' => fake()->sentence(), 'en' => fake()->sentence()],
        ];
    }

    public function today(): static
    {
        return $this->state(['date' => DailyIdea::today()]);
    }
}
