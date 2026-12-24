<?php

declare(strict_types=1);

namespace Modules\Recipe\Traits;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Modules\Recipe\Rules\Slug;

/**
 * A `slug` column that names the record in the app and the code, the same in every environment. The admin types it;
 * a rename never changes it. A record created without one (a tag typed into a recipe, a seeded meal) gets one from
 * its name. The model has a translatable `name`.
 */
trait HasFixedSlug
{
    public static function bootHasFixedSlug(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->slug)) {
                $model->slug = $model->freeSlugFrom($model->slugFromName());
            }
        });
    }

    /**
     * The slug of the name in a Latin-script locale first, then in Arabic (transliterated), else the model's name
     * (`tag`, `meal`).
     */
    public function slugFromName(): string
    {
        return static::firstSlugOf($this->getTranslations('name')) ?? Str::snake(class_basename(static::class));
    }

    /**
     * The first text that makes a valid slug, trying Latin-script locales before Arabic, or `null` when none does.
     *
     * @param  array<string, string|null>  $textsByLocale
     */
    public static function firstSlugOf(array $textsByLocale): ?string
    {
        return supportedLocales()
            ->sortBy(fn (string $locale): bool => $locale === config('app.fallback_locale'))
            ->map(fn (string $locale): string => Str::slug((string) Arr::get($textsByLocale, $locale)))
            ->first(fn (string $slug): bool => preg_match(Slug::PATTERN, $slug) === 1);
    }

    /**
     * The slug itself when no other record has it, else the first free `slug-2`, `slug-3`…
     */
    public function freeSlugFrom(string $slug): string
    {
        $slug = rtrim(Str::limit($slug, Slug::MAX_LENGTH - 4, ''), '-');
        $candidate = $slug;

        for ($suffix = 2; $this->slugIsTaken($candidate); $suffix++) {
            $candidate = "{$slug}-{$suffix}";
        }

        return $candidate;
    }

    private function slugIsTaken(string $slug): bool
    {
        return static::query()->where('slug', $slug)->whereKeyNot($this->getKey())->exists();
    }
}
