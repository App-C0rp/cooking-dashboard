<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Resources\DailyIdeas\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;
use Modules\Explore\Filament\Resources\DailyIdeas\DailyIdeaResource;

class ListDailyIdeas extends ListRecords
{
    use Translatable;

    protected static string $resource = DailyIdeaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            CreateAction::make(),
        ];
    }
}
