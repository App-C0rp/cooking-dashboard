<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Resources;

use App\Http\Resources\V1\EnumResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Recipe\Models\RecipeIngredient;

/**
 * One ingredient line. `quantity` is for one person.
 *
 * @mixin RecipeIngredient
 */
class RecipeIngredientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'text' => $this->text,
            'quantity' => $this->quantity,
            'unit' => $this->unit === null ? null : EnumResource::make($this->unit),
            'translations' => $this->getTranslations(),
        ];
    }
}
