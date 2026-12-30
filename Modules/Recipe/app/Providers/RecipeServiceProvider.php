<?php

declare(strict_types=1);

namespace Modules\Recipe\Providers;

use App\Support\ModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Modules\Recipe\Listeners\KeepDishTypeUsedByRecipes;
use Modules\Recipe\Listeners\MoveGuestFavorites;
use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Recipe;
use Modules\User\Events\GuestSignedIn;

/**
 * Recipe: the recipes with their ingredient lines, steps and video, and what organises them: meals, dish types and
 * tags (spatie/laravel-tags).
 *
 * Tier 2 (workflow): recipes have rules (only published ones reach the app; paid ones lock their steps and video; a
 * featured recipe needs a video; a dish type in use can't be deleted), so business actions go in services as they
 * appear. It depends on Ramadan (the upcoming meal) and on User (a guest's favourites follow them when they sign in).
 */
class RecipeServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Recipe';

    protected string $nameLower = 'recipe';

    /**
     * @var array<int, class-string>
     */
    protected array $providers = [
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'recipe' => Recipe::class,
            'meal' => Meal::class,
            'dish_type' => DishType::class,
        ]);

        DishType::deleting(KeepDishTypeUsedByRecipes::class.'@handle');
        Event::listen(GuestSignedIn::class, MoveGuestFavorites::class);
    }
}
