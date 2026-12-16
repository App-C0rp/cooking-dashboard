<?php

declare(strict_types=1);

namespace App\Support\BunnyStream;

use RuntimeException;

class UnexpectedResponseException extends RuntimeException
{
    public function __construct(string $videoId)
    {
        parent::__construct("Bunny Stream returned no valid length for video {$videoId}.");
    }
}
