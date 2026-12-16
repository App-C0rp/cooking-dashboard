<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Resources;

use App\Http\Resources\V1\MediaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Catalog\Models\Cuisine;

/**
 * @mixin Cuisine
 */
class CuisineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'tagline' => $this->tagline,
            'description' => $this->description,
            'translations' => $this->getTranslations(),
            'image' => MediaResource::make($this->whenLoaded('image')),
        ];
    }
}
