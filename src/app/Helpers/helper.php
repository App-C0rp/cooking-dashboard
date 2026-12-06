<?php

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
