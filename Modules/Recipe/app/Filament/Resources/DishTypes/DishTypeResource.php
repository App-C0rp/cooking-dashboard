<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\DishTypes;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use Modules\Recipe\Filament\Resources\DishTypes\Pages\CreateDishType;
use Modules\Recipe\Filament\Resources\DishTypes\Pages\EditDishType;
use Modules\Recipe\Filament\Resources\DishTypes\Pages\ListDishTypes;
use Modules\Recipe\Filament\Schemas\NamedImageListForm;
use Modules\Recipe\Filament\Schemas\NamedImageListTable;
use Modules\Recipe\Models\DishType;

class DishTypeResource extends Resource
{
    use Translatable;

    protected static ?string $model = DishType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('recipe::dashboard.dish_type.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('recipe::dashboard.dish_type.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('recipe::dashboard.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return NamedImageListForm::configure($schema, DishType::class);
    }

    public static function table(Table $table): Table
    {
        return NamedImageListTable::configure($table, DeleteAction::make());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDishTypes::route('/'),
            'create' => CreateDishType::route('/create'),
            'edit' => EditDishType::route('/{record}/edit'),
        ];
    }
}
