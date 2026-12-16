<?php

declare(strict_types=1);

namespace Modules\Explore\Filament\Resources\Reels\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Modules\Explore\Filament\Forms\PublishedRecipeSelect;

class ReelForm
{
    /**
     * Longest reel length, in seconds (`video_duration` is an unsigned int; a reel is a short clip).
     */
    public const int MAX_VIDEO_DURATION = 3600;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                PublishedRecipeSelect::make(),
                TextInput::make('video_id')
                    ->label(__('explore::dashboard.fields.video_id'))
                    ->required()
                    ->maxLength(64),
                TextInput::make('video_duration')
                    ->label(__('explore::dashboard.fields.video_duration'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(self::MAX_VIDEO_DURATION),
                Toggle::make('is_active')
                    ->label(__('explore::dashboard.fields.is_active'))
                    ->helperText(__('explore::dashboard.fields.is_active_help'))
                    ->default(true),
            ]);
    }
}
