<?php

namespace Modules\Core\Interfaces;

interface SearchableStateEnum
{
    public function label(?string $local = null): string;

    public static function findMatchingCases(string $needle): array;
}
