<?php

declare(strict_types=1);

namespace Modules\Catalog\Filament\Resources\Ingredients\Pages;

use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;
use Modules\Catalog\Filament\Resources\Ingredients\IngredientResource;

class CreateIngredient extends CreateRecord
{
    use Translatable;

    protected static string $resource = IngredientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
