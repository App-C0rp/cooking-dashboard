<?php

declare(strict_types=1);

namespace Modules\Recipe\Enums;

use App\Traits\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * A mood or taste a recipe fits, for the mood chips, Pick for me and the user's taste chips.
 */
enum Tag: string implements HasLabel
{
    use HasTranslatedLabel;

    case Hungry = 'hungry';
    case Quick = 'quick';
    case Sweet = 'sweet';
    case Healthy = 'healthy';
    case Homestyle = 'homestyle';
    case HighProtein = 'high_protein';
    case Spicy = 'spicy';
    case StreetFood = 'street_food';

    protected static function labelKey(): string
    {
        return 'recipe::enums.tag';
    }
}
