<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Tags\Pages;

use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;
use Modules\Recipe\Filament\Actions\DeleteAndDetachFromRecipesAction;
use Modules\Recipe\Filament\Resources\Tags\TagResource;

class EditTag extends EditRecord
{
    use Translatable;

    protected static string $resource = TagResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            DeleteAndDetachFromRecipesAction::make(),
        ];
    }
}
