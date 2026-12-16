<?php

declare(strict_types=1);

namespace Modules\Catalog\Filament\Resources\Cuisines\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Catalog\Models\Cuisine;

class CuisinesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->label(__('catalog::dashboard.fields.image'))
                    ->collection(Cuisine::IMAGE_COLLECTION),
                TextColumn::make('name')
                    ->label(__('catalog::dashboard.fields.name'))
                    ->searchable(),
                TextColumn::make('tagline')
                    ->label(__('catalog::dashboard.fields.tagline')),
            ])
            ->reorderable(Cuisine::SORT_COLUMN)
            ->defaultSort(Cuisine::SORT_COLUMN)
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
