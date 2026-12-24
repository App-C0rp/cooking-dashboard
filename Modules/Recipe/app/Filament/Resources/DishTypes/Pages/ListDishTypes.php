<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\DishTypes\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;
use Modules\Recipe\Filament\Resources\DishTypes\DishTypeResource;

class ListDishTypes extends ListRecords
{
    use Translatable;

    protected static string $resource = DishTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            CreateAction::make(),
        ];
    }
}
