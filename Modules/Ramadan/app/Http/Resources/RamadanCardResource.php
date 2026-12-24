<?php

declare(strict_types=1);

namespace Modules\Ramadan\Http\Resources;

use App\Http\Resources\V1\EnumResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Ramadan\Support\RamadanClock;

/**
 * The Ramadan card on Home: the day of Ramadan and the upcoming meal, with the time the app counts down to.
 *
 * @mixin RamadanClock
 */
class RamadanCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'is_ramadan' => $this->isRamadan(),
            'day' => $this->day(),
            'upcoming_meal' => EnumResource::make($this->upcomingMeal()),
            'upcoming_meal_at' => $this->upcomingMealAt(),
        ];
    }
}
