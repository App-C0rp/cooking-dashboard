<?php

namespace App\Traits;

use App\Enums\SortDirection;
use EloquentFilter\Filterable;

/**
 * @method static filter($request = [], $filter = null): Illuminate\Database\Eloquent\Builder
 */
trait FilterableWithModule
{
    use Filterable;

    public function modelFilter()
    {
        return str_replace('\Models\\', '\ModelFilters\\', static::class).'Filter';
    }

    public function modelSort()
    {
        return str_replace('\Models\\', '\ModelSort\\', static::class).'Sort';
    }

    public function scopeSort($query, $sortable = [], $sort = null)
    {
        return $query->filter($this->normalizeSortable($sortable), $sort ?? $this->modelSort());
    }

    /**
     * Keep only array sort entries and force every given direction to `asc` or `desc`, so no sort method ever
     * receives a raw, client-supplied direction.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function normalizeSortable(mixed $sortable): array
    {
        return collect(is_array($sortable) ? $sortable : [])
            ->filter(fn ($sortData) => is_array($sortData))
            ->map(fn (array $sortData) => array_key_exists('type', $sortData)
                ? [...$sortData, 'type' => SortDirection::resolve($sortData)->value]
                : $sortData)
            ->all();
    }

    public function scopePaginateFilter($query, $perPage = null, $columns = ['*'], $pageName = 'page', $page = null)
    {
        $this->perPage = config('eloquentfilter.paginate_limit');

        $perPage = $perPage == (int) $perPage ? $perPage : $this->perPage;
        $paginator = $query->paginate(min($perPage, 150), $columns, $pageName, $page);
        $paginator->appends($this->filtered);

        return $paginator;
    }
}
