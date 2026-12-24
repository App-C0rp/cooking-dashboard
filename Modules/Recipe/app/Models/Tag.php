<?php

declare(strict_types=1);

namespace Modules\Recipe\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Modules\Recipe\Traits\HasFixedSlug;
use Spatie\Tags\Tag as SpatieTag;

/**
 * A recipe tag (شيف لينا، وجبات سريعة…), from spatie/laravel-tags (`tags.tag_model`). Its slug is the fixed name the
 * app filters by (`?tags=lina`): one text the admin types, where spatie keeps one per locale and rebuilds them from
 * the name on every save.
 */
class Tag extends SpatieTag
{
    use HasFixedSlug;

    /**
     * @var array<int, string>
     */
    public array $translatable = ['name'];

    /**
     * Turns off spatie's `HasSlug`, which would overwrite the slug from the name on every save.
     */
    public static function bootHasSlug(): void {}

    /**
     * @return MorphToMany<Recipe, $this>
     */
    public function recipes(): MorphToMany
    {
        return $this->morphedByMany(Recipe::class, 'taggable');
    }

    /**
     * Spatie's lookups match a name or a slug in one locale, reading the slug as json. Here the slug is one text, so
     * they match the name in that locale, or the slug as it is.
     *
     * @param  array<int, string>  $names
     * @return Collection<int, static>
     */
    #[\Override]
    public static function findManyFromString(array $names, ?string $type = null, ?string $locale = null): Collection
    {
        if (blank($names)) {
            return Collection::make();
        }

        $locale ??= static::getLocale();

        return static::query()
            ->where('type', $type)
            ->where(fn ($query) => $query->whereIn("name->{$locale}", $names)->orWhereIn('slug', $names))
            ->get();
    }

    /**
     * @return Collection<int, static>
     */
    #[\Override]
    public static function findFromStringOfAnyType(string $name, ?string $locale = null): Collection
    {
        $locale ??= static::getLocale();

        return static::query()->where("name->{$locale}", $name)->orWhere('slug', $name)->get();
    }

    #[\Override]
    public function matchesString(string $name, ?string $locale = null): bool
    {
        return $this->getTranslation('name', $locale ?? static::getLocale(), false) === $name || $this->slug === $name;
    }
}
