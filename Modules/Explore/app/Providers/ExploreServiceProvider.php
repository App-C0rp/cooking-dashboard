<?php

declare(strict_types=1);

namespace Modules\Explore\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Explore\Models\DailyIdea;
use Modules\Explore\Models\Reel;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Explore: the idea of the day (with the past days) and the reels, each pointing to a recipe.
 *
 * Tier 1 (CRUD): content picked in the dashboard and read by the app. Its only rule (show a pick only while its
 * recipe is published) is a model scope, so it has no services. It depends on Recipe.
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
    }
}
