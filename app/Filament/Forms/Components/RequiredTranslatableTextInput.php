<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Filament\Rules\FilledInDefaultLocale;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Livewire\Component;

/**
 * A translatable text input that is required in the default locale (Arabic) and optional in the others.
 * Use it on resources that use lara-zeus/spatie-translatable's locale switcher, on the record or inside a
 * relationship repeater.
 *
 * `uniqueInDefaultLocale()` refuses a value another record of the same model already has in the default locale.
 */
final class RequiredTranslatableTextInput extends TextInput
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->markAsRequired(fn (Component $livewire): bool => FilledInDefaultLocale::isDefaultLocaleActive($livewire))
            ->rule(fn (Component $livewire): FilledInDefaultLocale => new FilledInDefaultLocale(
                $livewire,
                Str::after($this->getStatePath(), "{$livewire->form->getStatePath()}."),
            ));
    }

    /**
     * Checked only while the default locale is active: that is the only time its value can change.
     */
    public function uniqueInDefaultLocale(): static
    {
        return $this->rule(
            fn (Component $livewire, ?Model $record, string $model): Unique => Rule::unique(
                $model,
                "{$this->getName()}->".FilledInDefaultLocale::defaultLocale($livewire),
            )->ignore($record),
            fn (Component $livewire): bool => FilledInDefaultLocale::isDefaultLocaleActive($livewire),
        );
    }
}
