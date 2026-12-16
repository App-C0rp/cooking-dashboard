<?php

declare(strict_types=1);

namespace Modules\Explore\Listeners;

use Modules\Explore\Models\DailyIdea;
use Modules\Recipe\Models\Recipe;

/**
 * Refuses to permanently delete a recipe that was picked as a daily idea. It runs on `forceDeleting`, before the
 * media library removes the recipe's image. A normal (soft) delete is allowed: the idea is then hidden.
 */
class KeepRecipeUsedByDailyIdeas
{
    public function handle(Recipe $recipe): ?bool
    {
        if (DailyIdea::query()->whereBelongsTo($recipe)->doesntExist()) {
            return null;
        }

        return false;
    }
}
