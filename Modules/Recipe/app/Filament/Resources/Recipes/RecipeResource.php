<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Recipes;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use Modules\Recipe\Filament\Resources\Recipes\Pages\CreateRecipe;
use Modules\Recipe\Filament\Resources\Recipes\Pages\EditRecipe;
use Modules\Recipe\Filament\Resources\Recipes\Pages\ListRecipes;
use Modules\Recipe\Filament\Resources\Recipes\Schemas\RecipeForm;
use Modules\Recipe\Filament\Resources\Recipes\Tables\RecipesTable;
use Modules\Recipe\Models\Recipe;

class RecipeResource extends Resource
{
    use Translatable;

    protected static ?string $model = Recipe::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('recipe::dashboard.recipe.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('recipe::dashboard.recipe.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('recipe::dashboard.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return RecipeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RecipesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRecipes::route('/'),
            'create' => CreateRecipe::route('/create'),
            'edit' => EditRecipe::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Recipe>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
