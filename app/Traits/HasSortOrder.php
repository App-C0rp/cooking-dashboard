<?php

declare(strict_types=1);

namespace App\Traits;

use Spatie\EloquentSortable\SortableTrait;

/**
 * Records that staff put in order in the dashboard, by a `sort_order` column, with spatie/eloquent-sortable. The
 * model implements `Spatie\EloquentSortable\Sortable`. A new record goes to the end of the list unless it is given
 * an order. `ordered()` lists records in order; Filament tables use `->reorderable(Model::SORT_COLUMN)`.
 */
trait HasSortOrder
{
    use SortableTrait;

    public const string SORT_COLUMN = 'sort_order';

    /**
     * @var array{order_column_name: string}
     */
    public array $sortable = [
        'order_column_name' => self::SORT_COLUMN,
    ];

    public function shouldSortWhenCreating(): bool
    {
        return $this->getAttribute(self::SORT_COLUMN) === null;
    }
}
