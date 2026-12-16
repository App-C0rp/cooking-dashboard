<?php

declare(strict_types=1);

namespace Modules\Explore\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Explore\Listeners\KeepRecipeUsedByDailyIdeas;
use Modules\Explore\Models\DailyIdea;
use Modules\Explore\Models\Reel;
use Modules\Recipe\Models\Recipe;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Explore: the idea of the day (with the past days) and the reels, each pointing to a recipe.
 *
 * Tier 1 (CRUD): content picked in the dashboard and read by the app. Its rules are small: a pick shows only while
 * its recipe is published (a model scope), and a recipe used as a daily idea can't be deleted for good (a
 * listener), so it has no services. It depends on Recipe.
 */
class ExploreServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Explore';

    protected string $nameLower = 'explore';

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
            'daily_idea' => DailyIdea::class,
            'reel' => Reel::class,
        ]);

        Recipe::forceDeleting(KeepRecipeUsedByDailyIdeas::class.'@handle');
    }
}
