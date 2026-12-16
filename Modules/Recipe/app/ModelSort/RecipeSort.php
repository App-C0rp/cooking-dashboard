<?php

declare(strict_types=1);

namespace Modules\Recipe\ModelSort;

use EloquentFilter\ModelFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Modules\Recipe\Models\Recipe;

/**
 * The recipe list order: `sort[published_at][type]` (newest first by default) or `sort[cook_minutes][type]`.
 * `FilterableWithModule` has already forced every `type` to `asc` or `desc`.
 *
 * @mixin Builder<Recipe>
 */
class RecipeSort extends ModelFilter
{
    public function setup(): void
    {
        if ($this->input() !== []) {
            return;
        }

        $this->latest('published_at')->latest('id');
    }

    /**
     * @param  array{type: string}  $sortData
     */
    public function publishedAt(array $sortData): self
    {
        return $this->orderBy('published_at', Arr::get($sortData, 'type'))->orderBy('id', Arr::get($sortData, 'type'));
    }

    /**
     * @param  array{type: string}  $sortData
     */
    public function cookMinutes(array $sortData): self
    {
        return $this->orderBy('cook_minutes', Arr::get($sortData, 'type'))->orderBy('id');
    }
}
