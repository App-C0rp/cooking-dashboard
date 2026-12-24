<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Modules\Recipe\Rules\Slug;

/**
 * The slug the admin types for a tag or a meal: the fixed name the app and the code use (see `HasFixedSlug`).
 */
class SlugInput
{
    public static function make(string $helperText): TextInput
    {
        return TextInput::make('slug')
            ->label(__('recipe::dashboard.fields.slug'))
            ->helperText($helperText)
            ->required()
            ->maxLength(Slug::MAX_LENGTH)
            ->rule(new Slug)
            ->unique(ignoreRecord: true)
            ->extraInputAttributes(['dir' => 'ltr']);
    }

    public static function column(): TextColumn
    {
        return TextColumn::make('slug')
            ->label(__('recipe::dashboard.fields.slug'))
            ->searchable()
            ->copyable();
    }
}
