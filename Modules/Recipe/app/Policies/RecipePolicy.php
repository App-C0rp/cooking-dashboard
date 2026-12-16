<?php

declare(strict_types=1);

namespace Modules\Recipe\Policies;

use App\Models\User;
use Modules\Recipe\Models\Recipe;

class RecipePolicy
{
    /**
     * Whether the user may see a recipe's steps and video. Free recipes are open to everyone, guests included.
     * Subscribers will see every recipe once the Subscription module exists.
     */
    public function viewContent(?User $user, Recipe $recipe): bool
    {
        return $recipe->is_free;
    }
}
