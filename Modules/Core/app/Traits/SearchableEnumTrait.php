<?php

namespace Modules\Core\Traits;

use Illuminate\Support\Str;

trait SearchableEnumTrait
{
    public static function findMatchingCases(string $needle): array
    {
        return collect(self::cases())
            ->filter(fn ($case) => $case->isLabelMatching($needle))
            ->map
            ->value
            ->all();
    }

    public function isLabelMatching(string $needle): bool
    {
        return supportedLocales()->contains(
            fn (string $locale): bool => Str::of($this->label($locale))->lower()->contains(Str::lower($needle))
        );
    }
}
