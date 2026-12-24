<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Schemas;

use App\Filament\Forms\Components\RequiredTranslatableTextInput;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

/**
 * The form of a short list that the app shows as image tiles (meals, dish types): a unique name, any fields the list
 * adds (a meal's slug), and an image.
 */
class NamedImageListForm
{
    /**
     * @param  class-string<Model>  $model  a model that uses `HasImage`
     * @param  array<int, Component>  $extraComponents  shown between the name and the image
     */
    public static function configure(Schema $schema, string $model, array $extraComponents = []): Schema
    {
        return $schema
            ->components([
                RequiredTranslatableTextInput::make('name')
                    ->label(__('recipe::dashboard.fields.name'))
                    ->maxLength(255)
                    ->uniqueInDefaultLocale(),
                ...$extraComponents,
                SpatieMediaLibraryFileUpload::make('image')
                    ->label(__('recipe::dashboard.fields.image'))
                    ->collection($model::IMAGE_COLLECTION)
                    ->image()
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}
