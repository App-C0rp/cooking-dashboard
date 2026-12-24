<?php

declare(strict_types=1);

namespace Modules\Recipe\ModelFilters;

use EloquentFilter\ModelFilter;
use Illuminate\Database\Eloquent\Builder;
use Modules\Recipe\Models\Recipe;

/**
 * The recipe list filters: `meal`, `dish_type` and `tag` (ids), `quick`, `has_video` and `featured`.
 * An unknown value matches nothing, so the list comes back empty instead of failing.
 *
 * @mixin Builder<Recipe>
 */
class RecipeFilter extends ModelFilter
{
    public function meal(mixed $mealId): self
    {
        return $this->whereHas('meals', fn (Builder $query): Builder => $query->whereKey($mealId));
    }

    public function dishType(mixed $dishTypeId): self
    {
        return $this->where('dish_type_id', $dishTypeId);
    }

    public function tag(mixed $tagId): self
    {
        return $this->whereHas('tags', fn (Builder $query): Builder => $query->whereKey($tagId));
    }

    public function quick(mixed $isQuick): self
    {
        if (! filter_var($isQuick, FILTER_VALIDATE_BOOLEAN)) {
            return $this;
        }

        return $this->where('cook_minutes', '<=', Recipe::QUICK_COOK_MINUTES);
    }

    public function hasVideo(mixed $hasVideo): self
    {
        if (! filter_var($hasVideo, FILTER_VALIDATE_BOOLEAN)) {
            return $this;
        }

        return $this->withVideo();
    }

    public function featured(mixed $isFeatured): self
    {
        if (! filter_var($isFeatured, FILTER_VALIDATE_BOOLEAN)) {
            return $this;
        }

        return $this->where('is_featured', true);
    }
}
