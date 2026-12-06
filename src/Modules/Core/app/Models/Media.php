<?php

namespace Modules\Core\Models;

use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\FileAdder;
use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;

class Media extends SpatieMedia
{
    /**
     * Syncs the model's collection to the given media ids: it copies the ids it does not hold yet and trashes the
     * media that are no longer given. A copy remembers its source in `copied_from_id`, so giving the source id
     * again keeps the copy instead of copying it twice.
     *
     * @param  array<int, int|string>  $fileIds
     */
    public static function copyAttachments(array $fileIds, HasMedia $model, string $collectionName): void
    {
        $fileIds = collect($fileIds)->map(fn (mixed $id): int => (int) $id);

        $mediaCreatedBefore = $model->media()
            ->where('collection_name', $collectionName)
            ->select('id', 'custom_properties->copied_from_id as copied_from_id', 'disk')
            ->get();

        $idsCreatedBefore = $mediaCreatedBefore
            ->pluck('id')
            ->merge($mediaCreatedBefore->pluck('copied_from_id'))
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->unique();

        $model->media()
            ->where('collection_name', $collectionName)
            ->whereNotIn('id', $mediaCreatedBefore
                ->filter(fn ($media): bool => $fileIds->contains((int) $media->id) || $fileIds->contains((int) $media->copied_from_id))
                ->pluck('id'))
            ->update(['collection_name' => 'trashed']);

        self::query()
            ->whereIn('id', $fileIds->diff($idsCreatedBefore))
            ->get()
            ->each(fn (Media $media) => $media->copy($model, $collectionName, fileAdderCallback: fn (FileAdder $fileAdder) => $fileAdder
                ->sanitizingFileName(fn (string $fileName): string => $fileName)
                ->withCustomProperties([...$media->custom_properties, 'copied_from_id' => $media->id])));
    }

    /**
     * Moves the given uploaded media into the model's collection (an upload first lands in the uploader's
     * `media_library` collection, then moves to the record it belongs to).
     *
     * @param  array<int, int|string>  $fileIds
     */
    public static function moveAttachments(array $fileIds, HasMedia $model, string $collectionName): void
    {
        self::query()
            ->whereIn('id', $fileIds)
            ->whereNot(fn ($query) => $query
                ->where('collection_name', $collectionName)
                ->whereMorphedTo('model', $model)
            )
            ->get()
            ->each(fn (Media $media) => $media->copy($model, $collectionName, fileAdderCallback: fn (FileAdder $fileAdder) => $fileAdder->sanitizingFileName(fn (string $fileName): string => $fileName)) && $media->forceDelete());
    }
}
