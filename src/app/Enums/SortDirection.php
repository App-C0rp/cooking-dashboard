<?php

namespace App\Enums;

use Illuminate\Support\Arr;

enum SortDirection: string
{
    case Asc = 'asc';
    case Desc = 'desc';

    /**
     * Resolve the direction of one sort entry (`sort[{key}][type]`), falling back to `$default` for anything that is
     * not `asc` or `desc`. The returned value is the only direction that may be written into raw SQL.
     */
    public static function resolve(mixed $sortData, self $default = self::Asc): self
    {
        $type = is_array($sortData) ? Arr::get($sortData, 'type') : null;

        return is_string($type)
            ? self::tryFrom(strtolower(trim($type))) ?? $default
            : $default;
    }
}
