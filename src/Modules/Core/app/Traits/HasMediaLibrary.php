<?php

namespace Modules\Core\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait HasMediaLibrary
{
    public static function storageLimit(): int
    {
        return config('model-media-library.storage_limit');
    }

    public function mediaLibraryCollectionName(): string
    {
        return config('model-media-library.collection_name');
    }

    public function mediaLibrary(): MorphMany
    {
        return $this->morphMany(Media::class, 'model')
            ->where('collection_name', $this->mediaLibraryCollectionName());
    }

    public function canUploadFile(UploadedFile $file): bool
    {
        return $this->mediaLibrary()->sum('size') + $file->getSize() <= $this->storageLimit();
    }

    public function removeUnUsedFiles(): int
    {
        return $this
            ->mediaLibrary()
            ->where(
                'created_at',
                '<',
                now()->subMinutes(config('model-media-library.un_used_file_life_time_minutes')))
            ->each(fn (Media $media) => $media->forceDelete());
    }
}
