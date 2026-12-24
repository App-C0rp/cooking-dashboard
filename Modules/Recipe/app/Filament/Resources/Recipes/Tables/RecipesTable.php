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
use Filament\Tables\Columns\SpatieTagsColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Models\Recipe;

class RecipesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['dishType', 'meals', 'tags']))
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->label(__('recipe::dashboard.fields.image'))
                    ->collection(Recipe::IMAGE_COLLECTION),
                TextColumn::make('title')
                    ->label(__('recipe::dashboard.fields.title'))
                    ->searchable(),
                TextColumn::make('dishType.name')
                    ->label(__('recipe::dashboard.fields.dish_type')),
                TextColumn::make('meals.name')
                    ->label(__('recipe::dashboard.fields.meals'))
                    ->badge(),
                SpatieTagsColumn::make('tags')
                    ->label(__('recipe::dashboard.fields.tags')),
                TextColumn::make('status')
                    ->label(__('recipe::dashboard.fields.status'))
                    ->badge(),
                IconColumn::make('is_featured')
                    ->label(__('recipe::dashboard.fields.is_featured'))
                    ->boolean(),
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
                SelectFilter::make('dish_type')
                    ->label(__('recipe::dashboard.fields.dish_type'))
                    ->relationship('dishType', 'name', fn (Builder $query): Builder => $query->ordered())
                    ->getOptionLabelFromRecordUsing(fn (Model $dishType): string => $dishType->name)
                    ->searchable(translatedSearchColumns('name'))
                    ->forceSearchCaseInsensitive(),
                SelectFilter::make('meals')
                    ->label(__('recipe::dashboard.fields.meals'))
                    ->relationship('meals', 'name', fn (Builder $query): Builder => $query->ordered())
                    ->getOptionLabelFromRecordUsing(fn (Model $meal): string => $meal->name)
                    ->multiple()
                    ->searchable(translatedSearchColumns('name'))
                    ->forceSearchCaseInsensitive(),
                SelectFilter::make('tags')
                    ->label(__('recipe::dashboard.fields.tags'))
                    ->relationship('tags', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Model $tag): string => $tag->name)
                    ->multiple()
                    ->searchable(translatedSearchColumns('name'))
                    ->forceSearchCaseInsensitive(),
                TernaryFilter::make('is_featured')
                    ->label(__('recipe::dashboard.fields.is_featured')),
                Filter::make('has_video')
                    ->label(__('recipe::dashboard.fields.has_video'))
                    ->query(fn (Builder $query): Builder => $query->withVideo()),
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
