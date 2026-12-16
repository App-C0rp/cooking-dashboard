<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * The locales the app serves, from `config('app.supported_locales')`. Never hard-code `['ar', 'en']`.
 *
 * @return Collection<int, string>
 */
function supportedLocales(): Collection
{
    return collect(config('app.supported_locales'));
}

/**
 * Expands rules for a translatable input to every supported locale:
 * `translatedRules(['name' => ['required', 'string']])` → `['name.ar' => [...], 'name.en' => [...]]`.
 *
 * @param  array<string, mixed>  $rules
 * @return array<string, mixed>
 */
function translatedRules(array $rules): array
{
    return collect($rules)->flatMap(function ($rule, $field) {
        return supportedLocales()->mapWithKeys(function ($locale) use ($field, $rule) {
            return [$field.'.'.$locale => $rule];
        });
    })->toArray();
}

/**
 * The JSON paths of a translatable attribute in every supported locale, for searching it in any language:
 * `translatedSearchColumns('title')` → `['title->ar', 'title->en']`. Pair it with Filament's
 * `->forceSearchCaseInsensitive()`, because MySQL compares JSON values case-sensitively.
 *
 * @return array<int, string>
 */
function translatedSearchColumns(string $attribute): array
{
    return supportedLocales()->map(fn (string $locale): string => "{$attribute}->{$locale}")->all();
}

/**
 * The text of a plain `{ar, en}` translation array (not a spatie-translatable attribute) in the current language,
 * falling back to the fallback locale (Arabic), or `null` when neither has text.
 *
 * @param  array<string, string|null>|null  $translations
 */
function localized(?array $translations): ?string
{
    if ($translations === null) {
        return null;
    }

    return Arr::get($translations, app()->getLocale()) ?: Arr::get($translations, config('app.fallback_locale'));
}
