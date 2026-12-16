<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Resources\Reels\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Explore\Filament\Resources\Reels\ReelResource;

class CreateReel extends CreateRecord
{
    protected static string $resource = ReelResource::class;
}
