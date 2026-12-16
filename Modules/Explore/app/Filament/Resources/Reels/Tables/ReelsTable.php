<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Resources\Reels\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Modules\Explore\Models\Reel;

class ReelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('recipe.title')
                    ->label(__('explore::dashboard.fields.recipe')),
                TextColumn::make('video_duration')
                    ->label(__('explore::dashboard.fields.video_duration')),
                ToggleColumn::make('is_active')
                    ->label(__('explore::dashboard.fields.is_active')),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('explore::dashboard.fields.is_active')),
            ])
            ->reorderable(Reel::SORT_COLUMN)
            ->defaultSort(Reel::SORT_COLUMN)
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
