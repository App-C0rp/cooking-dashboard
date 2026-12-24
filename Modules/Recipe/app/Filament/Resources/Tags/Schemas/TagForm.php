<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Tags\Schemas;

use App\Filament\Forms\Components\RequiredTranslatableTextInput;
use Filament\Schemas\Schema;
use Modules\Recipe\Filament\Schemas\SlugInput;

class TagForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                RequiredTranslatableTextInput::make('name')
                    ->label(__('recipe::dashboard.fields.name'))
                    ->maxLength(255)
                    ->uniqueInDefaultLocale(),
                SlugInput::make(__('recipe::dashboard.fields.tag_slug_help')),
            ]);
    }
}
