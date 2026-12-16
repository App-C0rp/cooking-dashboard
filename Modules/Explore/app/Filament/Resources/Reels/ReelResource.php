<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Resources\Reels;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Explore\Filament\Resources\Reels\Pages\CreateReel;
use Modules\Explore\Filament\Resources\Reels\Pages\EditReel;
use Modules\Explore\Filament\Resources\Reels\Pages\ListReels;
use Modules\Explore\Filament\Resources\Reels\Schemas\ReelForm;
use Modules\Explore\Filament\Resources\Reels\Tables\ReelsTable;
use Modules\Explore\Models\Reel;

class ReelResource extends Resource
{
    protected static ?string $model = Reel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('explore::dashboard.reel.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('explore::dashboard.reel.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('explore::dashboard.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return ReelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReelsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReels::route('/'),
            'create' => CreateReel::route('/create'),
            'edit' => EditReel::route('/{record}/edit'),
        ];
    }
}
