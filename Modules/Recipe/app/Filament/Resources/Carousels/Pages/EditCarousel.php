<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Carousels\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Recipe\Filament\Resources\Carousels\CarouselResource;

class EditCarousel extends EditRecord
{
    protected static string $resource = CarouselResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
