<?php

declare(strict_types=1);

namespace App\Filament\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Livewire\Component;

/**
 * A translatable field must be filled in the default locale (Arabic); other locales stay optional.
 *
 * The dashboard edits one locale at a time (lara-zeus/spatie-translatable). While another locale is active, the
 * default locale's value is read from the page's saved locale data, so the record can't be saved without it: the
 * record's own fields from `otherLocaleData`, and the fields of a relationship repeater's items (keyed by their full
 * path, such as `ingredients.record-5.text`) from `otherLocaleRelationshipData`.
 */
final class FilledInDefaultLocale implements ValidationRule
{
    /**
     * Run even when the field is empty: an empty field is exactly what this rule checks.
     */
    public bool $implicit = true;

    public function __construct(
        private readonly Component $livewire,
        private readonly string $statePath,
    ) {}

    public static function defaultLocale(Component $livewire): string
    {
        return $livewire::getResource()::getDefaultTranslatableLocale();
    }

    public static function isDefaultLocaleActive(Component $livewire): bool
    {
        return $livewire->activeLocale === self::defaultLocale($livewire);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $defaultLocale = self::defaultLocale($this->livewire);
        $defaultLocaleValue = self::isDefaultLocaleActive($this->livewire)
            ? $value
            : $this->savedValue($defaultLocale);

        if (filled($defaultLocaleValue)) {
            return;
        }

        $fail(__('validation.required_in_locale', ['locale' => __("locales.{$defaultLocale}")]));
    }

    /**
     * `Arr::get` reads an exact key before splitting it on dots, so a repeater item's path is found as one key.
     */
    private function savedValue(string $locale): mixed
    {
        $recordData = Arr::get($this->livewire->otherLocaleData, $locale, []);
        $relationshipData = Arr::get($this->livewire->otherLocaleRelationshipData, $locale, []);

        return Arr::get($recordData, $this->statePath) ?? Arr::get($relationshipData, $this->statePath);
    }
}
