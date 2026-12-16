<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Recipes\Pages;

use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;
use Modules\Recipe\Filament\Resources\Recipes\RecipeResource;

class CreateRecipe extends CreateRecord
{
    use Translatable;

    protected static string $resource = RecipeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
