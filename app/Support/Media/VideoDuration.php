<?php

declare(strict_types=1);

namespace App\Support\Media;

use getID3;
use Illuminate\Support\Arr;

/**
 * Reads a video file's length from its header with getID3 (pure PHP, no ffmpeg).
 */
class VideoDuration
{
    /**
     * The length in whole seconds, or `null` when the file has none that can be read.
     */
    public static function ofFile(string $path): ?int
    {
        $seconds = Arr::get((new getID3)->analyze($path), 'playtime_seconds');

        if (! is_numeric($seconds) || $seconds <= 0) {
            return null;
        }

        return max(1, (int) round((float) $seconds));
    }
}
