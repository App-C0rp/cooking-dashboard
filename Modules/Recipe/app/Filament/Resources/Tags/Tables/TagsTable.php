<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Tags\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Recipe\Filament\Actions\DeleteAndDetachFromRecipesAction;
use Modules\Recipe\Filament\Schemas\SlugInput;

class TagsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('recipe::dashboard.fields.name'))
                    ->searchable(translatedSearchColumns('name')),
                SlugInput::column(),
                TextColumn::make('recipes_count')
                    ->label(__('recipe::dashboard.fields.recipes_count'))
                    ->counts('recipes')
                    ->sortable(),
            ])
            ->defaultSort('name->'.config('app.locale'))
            ->recordActions([
                EditAction::make(),
                DeleteAndDetachFromRecipesAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
