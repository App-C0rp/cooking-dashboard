<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\TextInput;

/**
 * The form inputs of a record with a Bunny Stream video (see `HasBunnyVideo`): the video id, and its length,
 * which only Bunny fills.
 */
class BunnyVideoInputs
{
    private const int MAX_VIDEO_ID_LENGTH = 64;

    public static function videoId(): TextInput
    {
        return TextInput::make('video_id')
            ->label(__('dashboard.video.id'))
            ->maxLength(self::MAX_VIDEO_ID_LENGTH);
    }

    public static function duration(): TextInput
    {
        return TextInput::make('video_duration')
            ->label(__('dashboard.video.duration'))
            ->helperText(__('dashboard.video.duration_help'))
            ->disabled()
            ->dehydrated(false);
    }
}
