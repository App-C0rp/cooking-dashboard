<?php

declare(strict_types=1);

namespace Modules\Recipe\Enums;

use App\Traits\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The difficulty shown on a recipe.
 */
enum Difficulty: string implements HasLabel
{
    use HasTranslatedLabel;

    case VeryEasy = 'very_easy';
    case Easy = 'easy';
    case Medium = 'medium';

    protected static function labelKey(): string
    {
        return 'recipe::enums.difficulty';
    }
}
