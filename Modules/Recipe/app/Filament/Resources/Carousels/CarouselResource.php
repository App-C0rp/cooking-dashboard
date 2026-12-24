<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Carousels;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Recipe\Filament\Resources\Carousels\Pages\CreateCarousel;
use Modules\Recipe\Filament\Resources\Carousels\Pages\EditCarousel;
use Modules\Recipe\Filament\Resources\Carousels\Pages\ListCarousels;
use Modules\Recipe\Filament\Resources\Carousels\Schemas\CarouselForm;
use Modules\Recipe\Filament\Resources\Carousels\Tables\CarouselsTable;
use Modules\Recipe\Models\Carousel;

class CarouselResource extends Resource
{
    protected static ?string $model = Carousel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('recipe::dashboard.carousel.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('recipe::dashboard.carousel.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('recipe::dashboard.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return CarouselForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CarouselsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCarousels::route('/'),
            'create' => CreateCarousel::route('/create'),
            'edit' => EditCarousel::route('/{record}/edit'),
        ];
    }
}
