<?php

declare(strict_types=1);

namespace App\Support\Media;

/**
 * What the app accepts as a video, uploaded or linked (see `HasVideo`).
 */
final class Videos
{
    public const string COLLECTION = 'video';

    public const int MAX_SIZE_KILOBYTES = 512 * 1024;

    /**
     * @var array<int, string>
     */
    public const array EXTENSIONS = ['mp4', 'mov', 'webm'];

    /**
     * @var array<int, string>
     */
    public const array MIME_TYPES = ['video/mp4', 'application/mp4', 'video/quicktime', 'video/webm'];
}
