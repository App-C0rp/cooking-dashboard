<?php

declare(strict_types=1);

namespace App\Traits;

use App\Support\Media\VideoPath;
use App\Support\Media\Videos;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One video per record, on the media disk (`MEDIA_DISK`) like images, from one of two sources:
 * - uploaded in the dashboard: kept by the media library in the `video` collection;
 * - linked: a file already on the media disk (uploaded in Bunny's file manager, for example), in `video_path`.
 *
 * Never both: linking a file deletes the uploaded one. `video_duration` holds the length in seconds. Eager-load
 * `video` and return the video through `VideoResource`. The model implements `Spatie\MediaLibrary\HasMedia`.
 */
trait HasVideo
{
    use InteractsWithMedia;

    public const string VIDEO_COLLECTION = Videos::COLLECTION;

    /**
     * Registers the collection when the model is built rather than in `registerMediaCollections()`, so a model can
     * use this trait together with `HasImage`.
     */
    public function initializeHasVideo(): void
    {
        $this->addMediaCollection(self::VIDEO_COLLECTION)->singleFile();
    }

    public static function bootHasVideo(): void
    {
        static::saved(function (Model $model): void {
            if (! $model->isVideoLinked() || ! ($model->wasRecentlyCreated || $model->wasChanged('video_path'))) {
                return;
            }

            $model->clearMediaCollection(self::VIDEO_COLLECTION);
        });
    }

    /**
     * @return MorphOne<Media, $this>
     */
    public function video(): MorphOne
    {
        return $this->morphOne(config('media-library.media_model'), 'model')
            ->where('collection_name', self::VIDEO_COLLECTION);
    }

    /**
     * Records with a video, uploaded or linked.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withVideo(Builder $query): void
    {
        $query->where(fn (Builder $query): Builder => $query->whereNotNull('video_path')->orWhereHas('video'));
    }

    public function isVideoLinked(): bool
    {
        return filled($this->video_path);
    }

    /**
     * Needs `video` loaded when the video is not linked.
     */
    public function hasVideo(): bool
    {
        return $this->isVideoLinked() || $this->video !== null;
    }

    /**
     * Needs `video` loaded when the video is not linked.
     */
    public function videoUrl(): ?string
    {
        if ($this->isVideoLinked()) {
            return VideoPath::url($this->video_path);
        }

        return $this->video?->getUrl();
    }

    public function storeVideoDuration(?int $seconds): void
    {
        $this->forceFill(['video_duration' => $seconds])->saveQuietly();
    }
}
