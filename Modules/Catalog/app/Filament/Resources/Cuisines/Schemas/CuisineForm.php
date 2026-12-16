<?php

declare(strict_types=1);

namespace Modules\Catalog\Filament\Resources\Cuisines\Schemas;

use App\Filament\Forms\Components\RequiredTranslatableTextInput;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Modules\Catalog\Models\Cuisine;

class CuisineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                RequiredTranslatableTextInput::make('name')
                    ->maxLength(255),
                TextInput::make('tagline')
                    ->maxLength(255),
                Textarea::make('description')
                    ->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('image')
                    ->collection(Cuisine::IMAGE_COLLECTION)
                    ->image()
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}
