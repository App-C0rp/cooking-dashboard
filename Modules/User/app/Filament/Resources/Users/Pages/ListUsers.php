<?php

declare(strict_types=1);

namespace Modules\User\Filament\Resources\Users\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\User\Filament\Resources\Users\UserResource;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;
}
