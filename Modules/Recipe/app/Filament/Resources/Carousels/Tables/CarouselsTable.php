<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Carousels\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CarouselsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label(__('recipe::dashboard.fields.date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('items_count')
                    ->label(__('recipe::dashboard.fields.recipes_count'))
                    ->counts('items'),
                ToggleColumn::make('is_active')
                    ->label(__('recipe::dashboard.fields.is_active')),
            ])
            ->defaultSort('date', 'desc')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('recipe::dashboard.fields.is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
