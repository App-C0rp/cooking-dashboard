<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Records that staff put in order in the dashboard, by a `sort_order` column.
 */
trait HasSortOrder
{
    public const string SORT_COLUMN = 'sort_order';

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy(self::SORT_COLUMN)->orderBy($this->getKeyName());
    }
}
