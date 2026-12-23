<?php

declare(strict_types=1);

namespace Modules\Recipe\Listeners;

use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Recipe;

/**
 * Refuses to delete a dish type that a recipe still has, trashed recipes included: every recipe needs one.
 */
class KeepDishTypeUsedByRecipes
{
    public function handle(DishType $dishType): ?bool
    {
        if (Recipe::withTrashed()->whereBelongsTo($dishType)->doesntExist()) {
            return null;
        }

        return false;
    }
}
