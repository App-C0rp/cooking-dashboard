<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Carousels\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Recipe\Filament\Resources\Carousels\CarouselResource;

class ListCarousels extends ListRecords
{
    protected static string $resource = CarouselResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
