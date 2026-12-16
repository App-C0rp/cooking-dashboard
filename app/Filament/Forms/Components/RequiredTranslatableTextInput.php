<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Filament\Rules\FilledInDefaultLocale;
use Filament\Forms\Components\TextInput;
use Livewire\Component;

/**
 * A translatable text input that is required in the default locale (Arabic) and optional in the others.
 * Use it on resources that use lara-zeus/spatie-translatable's locale switcher.
 */
final class RequiredTranslatableTextInput extends TextInput
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->markAsRequired(fn (Component $livewire): bool => FilledInDefaultLocale::isDefaultLocaleActive($livewire))
            ->rule(fn (Component $livewire): FilledInDefaultLocale => new FilledInDefaultLocale($livewire, $this->getName()));
    }
}
