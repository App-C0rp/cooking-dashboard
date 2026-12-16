<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Resources\DailyIdeas;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use Modules\Explore\Filament\Resources\DailyIdeas\Pages\CreateDailyIdea;
use Modules\Explore\Filament\Resources\DailyIdeas\Pages\EditDailyIdea;
use Modules\Explore\Filament\Resources\DailyIdeas\Pages\ListDailyIdeas;
use Modules\Explore\Filament\Resources\DailyIdeas\Schemas\DailyIdeaForm;
use Modules\Explore\Filament\Resources\DailyIdeas\Tables\DailyIdeasTable;
use Modules\Explore\Models\DailyIdea;

class DailyIdeaResource extends Resource
{
    use Translatable;

    protected static ?string $model = DailyIdea::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('explore::dashboard.daily_idea.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('explore::dashboard.daily_idea.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('explore::dashboard.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return DailyIdeaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DailyIdeasTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDailyIdeas::route('/'),
            'create' => CreateDailyIdea::route('/create'),
            'edit' => EditDailyIdea::route('/{record}/edit'),
        ];
    }
}
