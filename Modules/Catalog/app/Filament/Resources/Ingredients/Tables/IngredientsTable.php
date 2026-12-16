<?php

declare(strict_types=1);

namespace Modules\Catalog\Filament\Resources\Ingredients\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class IngredientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('catalog::dashboard.fields.name'))
                    ->searchable(),
                IconColumn::make('is_common')
                    ->label(__('catalog::dashboard.fields.is_common'))
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_common')
                    ->label(__('catalog::dashboard.fields.is_common')),
            ])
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
