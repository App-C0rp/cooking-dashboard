<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Resources\DailyIdeas\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Modules\Explore\Filament\Forms\PublishedRecipeSelect;

class DailyIdeaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('date')
                    ->label(__('explore::dashboard.fields.date'))
                    ->required()
                    ->unique(ignoreRecord: true),
                PublishedRecipeSelect::make(),
                Textarea::make('reason')
                    ->label(__('explore::dashboard.fields.reason'))
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }
}
