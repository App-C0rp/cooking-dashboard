<?php

declare(strict_types=1);

namespace Modules\Recipe\Listeners;

use Modules\Recipe\Models\FavoriteRecipe;
use Modules\User\Events\GuestSignedIn;

/**
 * Gives the guest's favourites to the account they signed in to. Recipes the account already has are left behind,
 * and go when the guest is deleted.
 */
class MoveGuestFavorites
{
    public function handle(GuestSignedIn $event): void
    {
        FavoriteRecipe::query()
            ->where('user_id', $event->guest->id)
            ->whereNotIn('recipe_id', FavoriteRecipe::query()->where('user_id', $event->user->id)->pluck('recipe_id'))
            ->update(['user_id' => $event->user->id]);
    }
}
