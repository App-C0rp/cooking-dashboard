<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Resources;

use App\Http\Resources\V1\EnumResource;
use App\Http\Resources\V1\MediaResource;
use App\Http\Resources\V1\VideoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Recipe\Models\Recipe;

/**
 * A recipe as a card (lists load it without `steps`) or in full (the recipe page). When the user may not see the
 * recipe's content (see `RecipePolicy::viewContent()`), `is_locked` is true, the steps are `null` and the video keeps only its length (`url` is `null`).
 * `is_favorite` is about the user whose token was sent; without a token it is false.
 * `cost_per_person` and the ingredient quantities are for one person.
 *
 * @mixin Recipe
 */
class RecipeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isLocked = $this->isLockedFor($request->user('sanctum'));

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'cook_minutes' => $this->cook_minutes,
            'difficulty' => EnumResource::make($this->difficulty),
            'cost_per_person' => $this->cost_per_person,
            'is_featured' => $this->is_featured,
            'is_free' => $this->is_free,
            'is_locked' => $isLocked,
            'is_favorite' => $this->is_favorite,
            'has_video' => $this->hasVideo(),
            'steps' => $this->whenHas('steps', fn () => $isLocked ? null : RecipeStepResource::collection($this->steps)),
            'published_at' => $this->published_at,
            'translations' => $this->getTranslations(),
            'image' => MediaResource::make($this->whenLoaded('image')),
            'video' => $this->when($this->relationLoaded('video'), fn (): ?VideoResource => match (true) {
                ! $this->hasVideo() => null,
                $isLocked => VideoResource::withoutUrl($this->resource),
                default => VideoResource::make($this->resource),
            }),
            'dish_type' => DishTypeResource::make($this->whenLoaded('dishType')),
            'meals' => MealResource::collection($this->whenLoaded('meals')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'ingredients' => RecipeIngredientResource::collection($this->whenLoaded('ingredients')),
        ];
    }
}
