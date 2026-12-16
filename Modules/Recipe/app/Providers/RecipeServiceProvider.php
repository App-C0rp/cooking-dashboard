<?php

declare(strict_types=1);

namespace Modules\Recipe\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Catalog\Models\Ingredient;
use Modules\Recipe\Listeners\KeepIngredientUsedByRecipes;
use Modules\Recipe\Models\Recipe;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Recipe: the recipes with their ingredient lines, steps, video and categories.
 *
 * Tier 2 (workflow): recipes have rules (only published ones reach the app; paid ones lock their steps and video),
 * so business actions go in services as they appear. It depends on Catalog (cuisines, categories, ingredients).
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
        ]);

        Ingredient::deleting(KeepIngredientUsedByRecipes::class.'@handle');
    }
}
