<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Recipes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Models\Recipe;

class RecipesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('cuisine'))
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->label(__('recipe::dashboard.fields.image'))
                    ->collection(Recipe::IMAGE_COLLECTION),
                TextColumn::make('title')
                    ->label(__('recipe::dashboard.fields.title'))
                    ->searchable(),
                TextColumn::make('cuisine.name')
                    ->label(__('recipe::dashboard.fields.cuisine')),
                TextColumn::make('status')
                    ->label(__('recipe::dashboard.fields.status'))
                    ->badge(),
                IconColumn::make('is_free')
                    ->label(__('recipe::dashboard.fields.is_free'))
                    ->boolean(),
                TextColumn::make('published_at')
                    ->label(__('recipe::dashboard.fields.published_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('recipe::dashboard.fields.status'))
                    ->options(ContentStatus::class),
                TernaryFilter::make('is_free')
                    ->label(__('recipe::dashboard.fields.is_free')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
