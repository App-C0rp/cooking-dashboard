<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Resources\Reels\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Explore\Filament\Resources\Reels\ReelResource;

class EditReel extends EditRecord
{
    protected static string $resource = ReelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
