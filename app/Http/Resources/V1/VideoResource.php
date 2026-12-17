<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Traits\HasVideo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The video of a `HasVideo` record, uploaded or linked alike: where to play it and its length in seconds
 * (`null` until known). Needs `video` loaded.
 *
 * @mixin HasVideo
 */
class VideoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'url' => $this->videoUrl(),
            'duration' => $this->video_duration,
        ];
    }
}
