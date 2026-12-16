<?php

declare(strict_types=1);

namespace Modules\Explore\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Explore\Models\DailyIdea;
use Modules\Recipe\Http\Resources\RecipeResource;

/**
 * `date` is a calendar day (`2026-12-16`) in the app's local time zone, not a moment in time, so it is not
 * converted to UTC.
 *
 * @mixin DailyIdea
 */
class DailyIdeaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date->toDateString(),
            'reason' => $this->reason,
            'translations' => $this->getTranslations(),
            'recipe' => RecipeResource::make($this->whenLoaded('recipe')),
        ];
    }
}
