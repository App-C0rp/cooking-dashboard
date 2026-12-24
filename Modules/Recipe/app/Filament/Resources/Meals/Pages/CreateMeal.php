<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Meals\Pages;

use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;
use Modules\Recipe\Filament\Resources\Meals\MealResource;

class CreateMeal extends CreateRecord
{
    use Translatable;

    protected static string $resource = MealResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
