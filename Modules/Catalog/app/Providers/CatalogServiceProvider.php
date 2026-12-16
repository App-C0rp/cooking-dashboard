<?php

declare(strict_types=1);

namespace Modules\Catalog\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Cuisine;
use Modules\Catalog\Models\Ingredient;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Catalog: the reference data recipes point to (cuisines, categories, ingredients).
 *
 * Tier 1 (CRUD): plain lists edited in the dashboard and read by the app, with no business rules, so it has no
 * services. It depends on no other module.
 */
class CatalogServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Catalog';

    protected string $nameLower = 'catalog';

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
            'cuisine' => Cuisine::class,
            'category' => Category::class,
            'ingredient' => Ingredient::class,
        ]);
    }
}
