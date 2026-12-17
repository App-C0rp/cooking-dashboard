<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Resources;

use App\Http\Resources\V1\EnumResource;
use App\Http\Resources\V1\MediaResource;
use App\Http\Resources\V1\VideoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Catalog\Http\Resources\CategoryResource;
use Modules\Catalog\Http\Resources\CuisineResource;
use Modules\Recipe\Models\Recipe;

/**
 * A recipe as a card (lists load it without `steps`) or in full (the recipe page). When the user may not see the
 * recipe's content (see `RecipePolicy::viewContent()`), `is_locked` is true and the steps and video are `null`.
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
        $isLocked = $this->isLockedFor($request->user());

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'cook_minutes' => $this->cook_minutes,
            'servings' => $this->servings,
            'difficulty' => EnumResource::make($this->difficulty),
            'cost' => $this->cost,
            'tags' => EnumResource::collection($this->tags),
            'is_free' => $this->is_free,
            'is_locked' => $isLocked,
            'has_video' => $this->hasVideo(),
            'steps' => $this->whenHas('steps', fn () => $isLocked ? null : RecipeStepResource::collection($this->steps)),
            'published_at' => $this->published_at,
            'translations' => $this->getTranslations(),
            'image' => MediaResource::make($this->whenLoaded('image')),
            'video' => $this->when($this->relationLoaded('video'), fn (): ?VideoResource => $isLocked || ! $this->hasVideo() ? null : VideoResource::make($this->resource)),
            'cuisine' => CuisineResource::make($this->whenLoaded('cuisine')),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'ingredients' => RecipeIngredientResource::collection($this->whenLoaded('ingredients')),
        ];
    }
}
