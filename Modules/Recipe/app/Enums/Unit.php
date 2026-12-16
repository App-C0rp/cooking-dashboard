<?php

declare(strict_types=1);

namespace Modules\Recipe\Enums;

use App\Traits\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The unit shown after an ingredient line's quantity.
 */
enum Unit: string implements HasLabel
{
    use HasTranslatedLabel;

    case Piece = 'piece';
    case Gram = 'gram';
    case Kilo = 'kilo';
    case Cup = 'cup';
    case Tablespoon = 'tablespoon';
    case Teaspoon = 'teaspoon';
    case ToTaste = 'to_taste';

    protected static function labelKey(): string
    {
        return 'recipe::enums.unit';
    }
}
