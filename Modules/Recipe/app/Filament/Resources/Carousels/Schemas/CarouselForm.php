<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Carousels\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Modules\Recipe\Models\Recipe;

class CarouselForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('date')
                    ->label(__('recipe::dashboard.fields.date'))
                    ->default(today())
                    ->unique(ignoreRecord: true)
                    ->required(),
                Toggle::make('is_active')
                    ->label(__('recipe::dashboard.fields.is_active'))
                    ->default(true)
                    ->inline(false),
                Repeater::make('items')
                    ->label(__('recipe::dashboard.fields.carousel_recipes'))
                    ->helperText(__('recipe::dashboard.fields.carousel_recipes_help'))
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->simple(self::recipeSelect())
                    ->minItems(1)
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Only recipes with a video can be picked: the carousel plays their videos.
     */
    private static function recipeSelect(): Select
    {
        return Select::make('recipe_id')
            ->label(__('recipe::dashboard.recipe.singular'))
            ->relationship('recipe', 'title', fn (Builder $query): Builder => $query->withVideo())
            ->getOptionLabelFromRecordUsing(fn (Recipe $recipe): string => $recipe->title)
            ->searchable(translatedSearchColumns('title'))
            ->forceSearchCaseInsensitive()
            ->distinct()
            ->required();
    }
}
