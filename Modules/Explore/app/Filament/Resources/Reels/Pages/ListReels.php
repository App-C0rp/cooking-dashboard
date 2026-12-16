<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Resources\Reels\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Explore\Filament\Resources\Reels\ReelResource;

class ListReels extends ListRecords
{
    protected static string $resource = ReelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
