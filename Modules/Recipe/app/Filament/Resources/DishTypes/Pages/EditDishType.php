<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\DishTypes\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;
use Modules\Recipe\Filament\Resources\DishTypes\DishTypeResource;

class EditDishType extends EditRecord
{
    use Translatable;

    protected static string $resource = DishTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            DeleteAction::make(),
        ];
    }
}
