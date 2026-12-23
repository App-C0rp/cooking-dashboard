<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Meals\Pages;

use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;
use Modules\Recipe\Filament\Actions\DeleteAndDetachFromRecipesAction;
use Modules\Recipe\Filament\Resources\Meals\MealResource;

class EditMeal extends EditRecord
{
    use Translatable;

    protected static string $resource = MealResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            DeleteAndDetachFromRecipesAction::make(),
        ];
    }
}
