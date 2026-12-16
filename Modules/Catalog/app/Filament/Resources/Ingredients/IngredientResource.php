<?php

declare(strict_types=1);

namespace Modules\Catalog\Filament\Resources\Ingredients;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use Modules\Catalog\Filament\Resources\Ingredients\Pages\CreateIngredient;
use Modules\Catalog\Filament\Resources\Ingredients\Pages\EditIngredient;
use Modules\Catalog\Filament\Resources\Ingredients\Pages\ListIngredients;
use Modules\Catalog\Filament\Resources\Ingredients\Schemas\IngredientForm;
use Modules\Catalog\Filament\Resources\Ingredients\Tables\IngredientsTable;
use Modules\Catalog\Models\Ingredient;

class IngredientResource extends Resource
{
    use Translatable;

    protected static ?string $model = Ingredient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('catalog::dashboard.ingredient.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::dashboard.ingredient.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('catalog::dashboard.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return IngredientForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IngredientsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIngredients::route('/'),
            'create' => CreateIngredient::route('/create'),
            'edit' => EditIngredient::route('/{record}/edit'),
        ];
    }
}
