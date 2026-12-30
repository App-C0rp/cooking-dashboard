<?php

declare(strict_types=1);

namespace Modules\Recipe\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A recipe a user, guest or registered, added to their favourites.
 */
#[Fillable(['user_id', 'recipe_id'])]
class FavoriteRecipe extends Model {}
