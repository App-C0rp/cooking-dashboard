<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\DishTypes\Pages;

use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;
use Modules\Recipe\Filament\Resources\DishTypes\DishTypeResource;

class CreateDishType extends CreateRecord
{
    use Translatable;

    protected static string $resource = DishTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
