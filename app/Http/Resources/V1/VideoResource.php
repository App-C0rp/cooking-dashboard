<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Traits\HasVideo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The video of a `HasVideo` record, uploaded or linked alike: where to play it and its length in seconds
 * (`null` until known). Needs `video` loaded. `withoutUrl()` keeps the length but hides where to play it, for a
 * locked video.
 *
 * @mixin HasVideo
 *
 * @property-read int|null $video_duration
 */
class VideoResource extends JsonResource
{
    private bool $hidesUrl = false;

    public static function withoutUrl(mixed $resource): static
    {
        $videoResource = static::make($resource);
        $videoResource->hidesUrl = true;

        return $videoResource;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'url' => $this->hidesUrl ? null : $this->videoUrl(),
            'duration' => $this->video_duration,
        ];
    }
}
