<?php

declare(strict_types=1);

namespace Modules\Explore\Http\Resources;

use App\Http\Resources\V1\VideoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Explore\Models\Reel;
use Modules\Recipe\Http\Resources\RecipeResource;

/**
 * A reel is locked when its recipe is: `is_locked` is true and the video is `null`. Needs `recipe` and `video`
 * loaded.
 *
 * @mixin Reel
 */
class ReelResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isLocked = $this->recipe->isLockedFor($request->user());

        return [
            'id' => $this->id,
            'is_locked' => $isLocked,
            'video' => $isLocked || ! $this->hasVideo() ? null : VideoResource::make($this->resource),
            'recipe' => RecipeResource::make($this->whenLoaded('recipe')),
        ];
    }
}
