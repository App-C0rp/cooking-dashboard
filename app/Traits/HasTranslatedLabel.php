<?php

declare(strict_types=1);

namespace App\Traits;

/**
 * Labels for a backed enum from the lang files: `{labelKey()}.{value}`, e.g. `recipe::enums.difficulty.easy`.
 * The enum implements `Filament\Support\Contracts\HasLabel`, so the dashboard and the API show the same label.
 */
trait HasTranslatedLabel
{
    abstract protected static function labelKey(): string;

    public function getLabel(): string
    {
        return __(static::labelKey().".{$this->value}");
    }
}
