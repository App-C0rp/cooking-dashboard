<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Resources\Reels\Schemas;

use App\Filament\Forms\Components\BunnyVideoInputs;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Modules\Explore\Filament\Forms\PublishedRecipeSelect;

class ReelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                PublishedRecipeSelect::make(),
                BunnyVideoInputs::videoId()
                    ->required(),
                BunnyVideoInputs::duration(),
                Toggle::make('is_active')
                    ->label(__('explore::dashboard.fields.is_active'))
                    ->helperText(__('explore::dashboard.fields.is_active_help'))
                    ->default(true),
            ]);
    }
}
