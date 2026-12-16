<?php

declare(strict_types=1);

namespace Modules\Catalog\Filament\Resources\Cuisines;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use Modules\Catalog\Filament\Resources\Cuisines\Pages\CreateCuisine;
use Modules\Catalog\Filament\Resources\Cuisines\Pages\EditCuisine;
use Modules\Catalog\Filament\Resources\Cuisines\Pages\ListCuisines;
use Modules\Catalog\Filament\Resources\Cuisines\Schemas\CuisineForm;
use Modules\Catalog\Filament\Resources\Cuisines\Tables\CuisinesTable;
use Modules\Catalog\Models\Cuisine;

class CuisineResource extends Resource
{
    use Translatable;

    protected static ?string $model = Cuisine::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('catalog::dashboard.cuisine.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::dashboard.cuisine.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('catalog::dashboard.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return CuisineForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CuisinesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCuisines::route('/'),
            'create' => CreateCuisine::route('/create'),
            'edit' => EditCuisine::route('/{record}/edit'),
        ];
    }
}
