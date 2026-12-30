<?php

declare(strict_types=1);

namespace Modules\Recipe\ModelFilters;

use EloquentFilter\ModelFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Ramadan\Enums\RamadanMeal;
use Modules\Recipe\Models\Recipe;

/**
 * The recipe list filters: `tags` (slugs, any of them), `meal` (a slug), `upcoming_meal` (the next Ramadan meal),
 * `dish_type` (an id), `search` (title or ingredient text), `quick`, `has_video` and `featured`.
 * An unknown value matches nothing, so the list comes back empty instead of failing.
 *
 * @mixin Builder<Recipe>
 */
class RecipeFilter extends ModelFilter
{
    public const MIN_SEARCH_LENGTH = 2;

    private const LIKE_ESCAPE_CHARACTER = '!';

    public function meal(mixed $mealSlug): self
    {
        return $this->whereHas('meals', fn (Builder $query): Builder => $query->where($query->qualifyColumn('slug'), $mealSlug));
    }

    public function upcomingMeal(mixed $isUpcoming): self
    {
        if (! filter_var($isUpcoming, FILTER_VALIDATE_BOOLEAN)) {
            return $this;
        }

        return $this->meal(RamadanMeal::upcoming()->value);
    }

    public function dishType(mixed $dishTypeId): self
    {
        return $this->where('dish_type_id', $dishTypeId);
    }

    /**
     * `tags=lina,quick` or `tags[]=lina&tags[]=quick`. Blank and repeated slugs are ignored.
     */
    public function tags(mixed $tagSlugs): self
    {
        $slugs = self::slugsFrom($tagSlugs);

        if ($slugs->isEmpty()) {
            return $this;
        }

        return $this->whereHas('tags', fn (Builder $query): Builder => $query->whereIn($query->qualifyColumn('slug'), $slugs));
    }

    /**
     * Matches the title or any ingredient, in any language, ignoring letter case. Shorter than
     * `MIN_SEARCH_LENGTH` after trimming: ignored.
     */
    public function search(mixed $term): self
    {
        if (! is_string($term) || mb_strlen(trim($term)) < self::MIN_SEARCH_LENGTH) {
            return $this;
        }

        $pattern = self::containsPattern(trim($term));

        return $this->where(fn (Builder $query): Builder => self::whereAnyContains($query, translatedSearchColumns('title'), $pattern)
            ->orWhereHas('ingredients', fn (Builder $ingredients): Builder => self::whereAnyContains($ingredients, translatedSearchColumns('text'), $pattern)));
    }

    public function quick(mixed $isQuick): self
    {
        if (! filter_var($isQuick, FILTER_VALIDATE_BOOLEAN)) {
            return $this;
        }

        return $this->where('cook_minutes', '<=', Recipe::QUICK_COOK_MINUTES);
    }

    public function hasVideo(mixed $hasVideo): self
    {
        if (! filter_var($hasVideo, FILTER_VALIDATE_BOOLEAN)) {
            return $this;
        }

        return $this->withVideo();
    }

    public function featured(mixed $isFeatured): self
    {
        if (! filter_var($isFeatured, FILTER_VALIDATE_BOOLEAN)) {
            return $this;
        }

        return $this->where('is_featured', true);
    }

    /**
     * @return Collection<int, string>
     */
    private static function slugsFrom(mixed $tagSlugs): Collection
    {
        return collect(is_array($tagSlugs) ? $tagSlugs : explode(',', (string) $tagSlugs))
            ->filter(fn (mixed $slug): bool => is_string($slug))
            ->map(fn (string $slug): string => trim($slug))
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * A lowercase `LIKE` pattern that finds the term anywhere, with `%` and `_` in the term taken literally.
     */
    private static function containsPattern(string $term): string
    {
        $escape = self::LIKE_ESCAPE_CHARACTER;

        return '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], mb_strtolower($term)).'%';
    }

    /**
     * Lowercases each column, because MySQL compares text read from JSON case-sensitively. The escape character is
     * written out, since MySQL and SQLite disagree on a default.
     *
     * @param  list<string>  $columns
     */
    private static function whereAnyContains(Builder $query, array $columns, string $pattern): Builder
    {
        $grammar = $query->getQuery()->getGrammar();

        return $query->where(function (Builder $columnsQuery) use ($columns, $pattern, $grammar): void {
            foreach ($columns as $column) {
                $columnsQuery->orWhereRaw('lower('.$grammar->wrap($column).') like ? escape \''.self::LIKE_ESCAPE_CHARACTER.'\'', [$pattern]);
            }
        });
    }
}
