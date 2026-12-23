<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Carousels\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Recipe\Filament\Resources\Carousels\CarouselResource;

class CreateCarousel extends CreateRecord
{
    protected static string $resource = CarouselResource::class;
}
