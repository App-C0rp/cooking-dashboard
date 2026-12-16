<?php

declare(strict_types=1);

namespace Modules\Explore\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Recipe\Models\Recipe;

/**
 * Explore content that points to a recipe and is shown only while that recipe is published (and not deleted).
 */
trait BelongsToRecipe
{
    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withPublishedRecipe(Builder $query): void
    {
        $query->whereHas('recipe', fn (Builder $recipeQuery): Builder => $recipeQuery->published())
            ->with(['recipe' => fn (BelongsTo $recipeQuery): BelongsTo => $recipeQuery->forCard()]);
    }
}
