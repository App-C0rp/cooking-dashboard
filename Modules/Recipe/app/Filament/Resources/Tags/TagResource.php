<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Tags;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use Modules\Recipe\Filament\Resources\Tags\Pages\CreateTag;
use Modules\Recipe\Filament\Resources\Tags\Pages\EditTag;
use Modules\Recipe\Filament\Resources\Tags\Pages\ListTags;
use Modules\Recipe\Filament\Resources\Tags\Schemas\TagForm;
use Modules\Recipe\Filament\Resources\Tags\Tables\TagsTable;
use Modules\Recipe\Models\Tag;

/**
 * The recipe tags (شيف لينا، وجبات سريعة…). Admins also create tags while entering a recipe; this page renames and
 * deletes them.
 */
class TagResource extends Resource
{
    use Translatable;

    protected static ?string $model = Tag::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('recipe::dashboard.tag.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('recipe::dashboard.tag.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('recipe::dashboard.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return TagForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TagsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTags::route('/'),
            'create' => CreateTag::route('/create'),
            'edit' => EditTag::route('/{record}/edit'),
        ];
    }
}
