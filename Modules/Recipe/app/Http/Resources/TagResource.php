<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Tags\Tag;

/**
 * A recipe tag. Only its name is translated for the app; the slug is internal.
 *
 * @mixin Tag
 */
class TagResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'translations' => ['name' => $this->getTranslations('name')],
        ];
    }
}
