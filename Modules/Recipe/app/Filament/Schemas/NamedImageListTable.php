<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Schemas;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The table of a short list that the app shows as image tiles (meals, dish types), in the order the admin drags.
 */
class NamedImageListTable
{
    /**
     * @param  array<int, Column>  $extraColumns  shown after the name (a meal's slug)
     */
    public static function configure(Table $table, DeleteAction $deleteAction, array $extraColumns = []): Table
    {
        $model = $table->getModel();

        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->label(__('recipe::dashboard.fields.image'))
                    ->collection($model::IMAGE_COLLECTION),
                TextColumn::make('name')
                    ->label(__('recipe::dashboard.fields.name'))
                    ->searchable(translatedSearchColumns('name')),
                ...$extraColumns,
                TextColumn::make('recipes_count')
                    ->label(__('recipe::dashboard.fields.recipes_count'))
                    ->counts('recipes'),
            ])
            ->reorderable($model::SORT_COLUMN)
            ->defaultSort($model::SORT_COLUMN)
            ->recordActions([
                EditAction::make(),
                $deleteAction,
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
