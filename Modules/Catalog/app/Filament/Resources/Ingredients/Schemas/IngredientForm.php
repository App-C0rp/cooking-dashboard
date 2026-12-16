<?php

declare(strict_types=1);

namespace Modules\Catalog\Filament\Resources\Ingredients\Schemas;

use App\Filament\Forms\Components\RequiredTranslatableTextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class IngredientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                RequiredTranslatableTextInput::make('name')
                    ->maxLength(255),
                Toggle::make('is_common')
                    ->helperText('Suggested as a chip on Pick for me.'),
            ]);
    }
}
