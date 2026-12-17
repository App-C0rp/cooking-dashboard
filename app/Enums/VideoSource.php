<?php

declare(strict_types=1);

namespace App\Enums;

use App\Traits\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a `HasVideo` record's video comes from: uploaded in the dashboard, or linked from the media disk.
 */
enum VideoSource: string implements HasLabel
{
    use HasTranslatedLabel;

    case Upload = 'upload';
    case Link = 'link';

    protected static function labelKey(): string
    {
        return 'dashboard.video.sources';
    }
}
