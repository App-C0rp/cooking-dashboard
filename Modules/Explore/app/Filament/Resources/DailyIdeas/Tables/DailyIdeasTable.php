<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Resources\DailyIdeas\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DailyIdeasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label(__('explore::dashboard.fields.date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('recipe.title')
                    ->label(__('explore::dashboard.fields.recipe')),
                TextColumn::make('reason')
                    ->label(__('explore::dashboard.fields.reason'))
                    ->limit(60),
            ])
            ->defaultSort('date', 'desc')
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
