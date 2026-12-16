<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Filament\Rules\FilledInDefaultLocale;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * A translatable text input that is required in the default locale (Arabic) and optional in the others.
 * Use it on resources that use lara-zeus/spatie-translatable's locale switcher, on the record or inside a
 * relationship repeater.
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
}
