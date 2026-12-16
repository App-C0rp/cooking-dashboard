<?php

declare(strict_types=1);

namespace Modules\Recipe\Listeners;

use Modules\Catalog\Models\Ingredient;
use Modules\Recipe\Models\RecipeIngredient;

/**
 * Refuses to delete an ingredient that a recipe's ingredient line still points to.
 */
class KeepIngredientUsedByRecipes
{
    public function handle(Ingredient $ingredient): ?bool
    {
        if (RecipeIngredient::query()->whereBelongsTo($ingredient)->doesntExist()) {
            return null;
        }

        return false;
    }
}
