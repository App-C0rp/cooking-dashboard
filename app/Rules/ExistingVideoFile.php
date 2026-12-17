<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\Media\VideoPath;
use App\Support\Media\Videos;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A linked video (a path or URL, see `VideoPath`) is a video file that exists on the media disk.
 */
class ExistingVideoFile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $path = VideoPath::normalize(is_string($value) ? $value : null);

        if ($path === null) {
            return;
        }

        if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), Videos::EXTENSIONS, true)) {
            $fail(__('dashboard.video.not_a_video'));

            return;
        }

        if (! VideoPath::exists($path)) {
            $fail(__('dashboard.video.not_found'));
        }
    }
}
