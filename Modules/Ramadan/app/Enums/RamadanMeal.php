<?php

declare(strict_types=1);

namespace Modules\Ramadan\Enums;

use App\Traits\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The two Ramadan meals. The value is also the slug of the meal it names (`meals.slug`), so the Recipe module can
 * find the recipes for the upcoming meal.
 */
enum RamadanMeal: string implements HasLabel
{
    use HasTranslatedLabel;

    case Iftar = 'iftar';
    case Suhoor = 'suhoor';

    protected static function labelKey(): string
    {
        return 'ramadan::enums.ramadan_meal';
    }
}
