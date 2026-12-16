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
                    ->label(__('catalog::dashboard.fields.name'))
                    ->maxLength(255),
                TextInput::make('tagline')
                    ->label(__('catalog::dashboard.fields.tagline'))
                    ->maxLength(255),
                Textarea::make('description')
                    ->label(__('catalog::dashboard.fields.description'))
                    ->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('image')
                    ->label(__('catalog::dashboard.fields.image'))
                    ->collection(Cuisine::IMAGE_COLLECTION)
                    ->image()
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}
