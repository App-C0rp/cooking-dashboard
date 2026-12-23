<?php

declare(strict_types=1);

namespace Modules\Recipe\Providers;

use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Modules\Recipe\Listeners\KeepDishTypeUsedByRecipes;
use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Recipe;
use Modules\Recipe\Policies\TagPolicy;
use Nwidart\Modules\Support\ModuleServiceProvider;
use Spatie\Tags\Tag;

/**
 * Recipe: the recipes with their ingredient lines, steps and video, and what organises them: meals, dish types and
 * tags (spatie/laravel-tags).
 *
 * Tier 2 (workflow): recipes have rules (only published ones reach the app; paid ones lock their steps and video; a
 * featured recipe needs a video; a dish type in use can't be deleted), so business actions go in services as they
 * appear. It depends on no other module.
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

        $this->bootTags();
    }

    /**
     * Tags come from spatie/laravel-tags, so their recipes relation and their policy are registered here.
     */
    private function bootTags(): void
    {
        Tag::resolveRelationUsing(
            'recipes',
            fn (Tag $tag): MorphToMany => $tag->morphedByMany(Recipe::class, 'taggable'),
        );

        Gate::policy(Tag::class, TagPolicy::class);
    }
}
