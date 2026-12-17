<?php

declare(strict_types=1);

namespace Modules\Explore\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Explore\Models\Reel;
use Modules\Recipe\Models\Recipe;

/**
 * @extends Factory<Reel>
 */
class ReelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recipe_id' => Recipe::factory()->published(),
            'video_path' => 'videos/'.fake()->uuid().'.mp4',
            'video_duration' => fake()->numberBetween(15, 90),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
