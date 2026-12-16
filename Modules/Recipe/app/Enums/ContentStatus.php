<?php

declare(strict_types=1);

namespace Modules\Recipe\Enums;

use App\Traits\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Whether content reaches the app: only published content does.
 */
enum ContentStatus: string implements HasLabel
{
    use HasTranslatedLabel;

    case Draft = 'draft';
    case Published = 'published';

    protected static function labelKey(): string
    {
        return 'recipe::enums.content_status';
    }
}
