<?php

declare(strict_types=1);

namespace App\Support\Media;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The path of a video file on the media disk (`MEDIA_DISK`), as an admin links it: either the path itself
 * (`videos/koshari.mp4`) or the file's full URL, which is reduced to the path.
 */
class VideoPath
{
    public static function normalize(?string $input): ?string
    {
        $input = trim((string) $input);

        if ($input === '') {
            return null;
        }

        $diskUrlPrefix = Storage::disk(self::disk())->url('');

        if (Str::startsWith($input, $diskUrlPrefix)) {
            return rawurldecode(Str::after($input, $diskUrlPrefix));
        }

        if (Str::startsWith($input, ['http://', 'https://'])) {
            return ltrim(rawurldecode((string) parse_url($input, PHP_URL_PATH)), '/');
        }

        return ltrim($input, '/');
    }

    public static function url(string $path): string
    {
        return Storage::disk(self::disk())->url($path);
    }

    public static function exists(string $path): bool
    {
        return Storage::disk(self::disk())->exists($path);
    }

    public static function disk(): string
    {
        return config('media-library.disk_name');
    }
}
