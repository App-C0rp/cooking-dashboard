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
 * default locale's value is read from the page's saved locale data, so the record can't be saved without it.
 */
final class FilledInDefaultLocale implements ValidationRule
{
    /**
     * Run even when the field is empty: an empty field is exactly what this rule checks.
     */
    public bool $implicit = true;

    public function __construct(
        private readonly Component $livewire,
        private readonly string $field,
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
            : Arr::get($this->livewire->otherLocaleData, "{$defaultLocale}.{$this->field}");

        if (filled($defaultLocaleValue)) {
            return;
        }

        $fail(__('validation.required_in_locale', ['locale' => __("locales.{$defaultLocale}")]));
    }
}
