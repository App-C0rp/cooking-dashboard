<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Support\Media\VideoDuration;
use App\Support\Media\Videos;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Uploads a `HasVideo` model's video into its `video` collection on the media disk. Unlike the plain media field,
 * it streams the file from the upload's temporary copy instead of reading it into memory, and it stores the
 * video's length, read from that copy before the file leaves the server.
 */
class VideoUpload extends SpatieMediaLibraryFileUpload
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->collection(Videos::COLLECTION);
        $this->acceptedFileTypes(Videos::MIME_TYPES);
        $this->maxSize(Videos::MAX_SIZE_KILOBYTES);

        $this->saveUploadedFileUsing(static function (VideoUpload $component, TemporaryUploadedFile $file, Model $record): string {
            $record->storeVideoDuration(VideoDuration::ofFile($file->getRealPath()));

            return $record->addMedia($file->getRealPath())
                ->usingFileName($component->getUploadedFileNameForStorage($file))
                ->usingName(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
                ->toMediaCollection(Videos::COLLECTION, $component->getDiskName())
                ->getAttributeValue('uuid');
        });
    }

    /**
     * Deletes a removed video, and its length with it unless a linked video replaces it.
     */
    public function deleteAbandonedFiles(): void
    {
        parent::deleteAbandonedFiles();

        $record = $this->getRecord();

        if ($record === null || $record->isVideoLinked() || $record->getMedia(Videos::COLLECTION)->isNotEmpty()) {
            return;
        }

        $record->storeVideoDuration(null);
    }
}
