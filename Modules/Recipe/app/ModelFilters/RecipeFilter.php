<?php

declare(strict_types=1);

namespace Modules\Recipe\ModelFilters;

use EloquentFilter\ModelFilter;
use Illuminate\Database\Eloquent\Builder;
use Modules\Recipe\Models\Recipe;

/**
 * The recipe list filters: `category_id`, `cuisine_id`, `tag` (a mood chip), `quick` and `has_video`.
 * An unknown value matches nothing, so the list comes back empty instead of failing.
 *
 * @mixin Builder<Recipe>
 */
class RecipeFilter extends ModelFilter
{
    public function category(mixed $categoryId): self
    {
        return $this->whereHas('categories', fn (Builder $query): Builder => $query->whereKey($categoryId));
    }

    public function cuisine(mixed $cuisineId): self
    {
        return $this->where('cuisine_id', $cuisineId);
    }

    public function tag(mixed $tag): self
    {
        return $this->whereJsonContains('tags', $tag);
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

        return $this->whereNotNull('video_id');
    }
}
