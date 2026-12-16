<?php

declare(strict_types=1);

namespace Modules\Catalog\Filament\Resources\Categories\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Catalog\Models\Category;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->label(__('catalog::dashboard.fields.image'))
                    ->collection(Category::IMAGE_COLLECTION),
                TextColumn::make('name')
                    ->label(__('catalog::dashboard.fields.name'))
                    ->searchable(),
                TextColumn::make('description')
                    ->label(__('catalog::dashboard.fields.description'))
                    ->limit(),
            ])
            ->reorderable(Category::SORT_COLUMN)
            ->defaultSort(Category::SORT_COLUMN)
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
