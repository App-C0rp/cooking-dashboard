<?php

declare(strict_types=1);

namespace Modules\Ramadan\Providers;

use App\Support\ModuleServiceProvider;

/**
 * Ramadan: the Ramadan calendar and Cairo's prayer clock. It tells the app which day of Ramadan it is and which meal
 * is next, iftar or suhoor, and when (`RamadanClock`); the Recipe module asks it for the upcoming meal.
 *
 * Tier 3 (rich domain), kept small: the clock is a calculation, so it is a multi-method helper in `Support/`, with no
 * tables and no services. It depends on no other module.
 */
class RamadanServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Ramadan';

    protected string $nameLower = 'ramadan';

    /**
     * @var array<int, class-string>
     */
    protected array $providers = [
        RouteServiceProvider::class,
    ];
}
