<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Database\Eloquent\Relations\MorphOne;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One image per record, kept by the media library in the `image` collection. Eager-load `image` and return it
 * through `MediaResource`. The model must implement `Spatie\MediaLibrary\HasMedia`.
 */
trait HasImage
{
    use InteractsWithMedia;

    public const string IMAGE_COLLECTION = 'image';

    /**
     * Registers the collection when the model is built rather than in `registerMediaCollections()`, so a model can
     * use this trait together with `HasVideo`.
     */
    public function initializeHasImage(): void
    {
        $this->addMediaCollection(self::IMAGE_COLLECTION)->singleFile();
    }

    /**
     * @return MorphOne<Media, $this>
     */
    public function image(): MorphOne
    {
        return $this->morphOne(config('media-library.media_model'), 'model')
            ->where('collection_name', self::IMAGE_COLLECTION);
    }
}
