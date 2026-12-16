<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Forms;

use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Recipe\Models\Recipe;

/**
 * The recipe picker of the Explore forms: published recipes only, shown and searched by their title in any
 * language. It loads only the recipes that match the search, so it stays fast with many recipes.
 */
class PublishedRecipeSelect
{
    public static function make(): Select
    {
        return Select::make('recipe_id')
            ->label(__('explore::dashboard.fields.recipe'))
            ->helperText(__('explore::dashboard.fields.recipe_help'))
            ->relationship('recipe', 'title', fn (Builder $query): Builder => $query->published())
            ->getOptionLabelFromRecordUsing(fn (Model $recipe): string => $recipe->title)
            ->searchable(translatedSearchColumns('title'))
            ->forceSearchCaseInsensitive()
            ->required();
    }
}
