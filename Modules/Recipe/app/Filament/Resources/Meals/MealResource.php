<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Meals;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use Modules\Recipe\Filament\Actions\DeleteAndDetachFromRecipesAction;
use Modules\Recipe\Filament\Resources\Meals\Pages\CreateMeal;
use Modules\Recipe\Filament\Resources\Meals\Pages\EditMeal;
use Modules\Recipe\Filament\Resources\Meals\Pages\ListMeals;
use Modules\Recipe\Filament\Schemas\NamedImageListForm;
use Modules\Recipe\Filament\Schemas\NamedImageListTable;
use Modules\Recipe\Filament\Schemas\SlugInput;
use Modules\Recipe\Models\Meal;

class MealResource extends Resource
{
    use Translatable;

    protected static ?string $model = Meal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('recipe::dashboard.meal.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('recipe::dashboard.meal.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('recipe::dashboard.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return NamedImageListForm::configure($schema, Meal::class, [
            SlugInput::make(__('recipe::dashboard.fields.meal_slug_help')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return NamedImageListTable::configure($table, DeleteAndDetachFromRecipesAction::make(), [SlugInput::column()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMeals::route('/'),
            'create' => CreateMeal::route('/create'),
            'edit' => EditMeal::route('/{record}/edit'),
        ];
    }
}
