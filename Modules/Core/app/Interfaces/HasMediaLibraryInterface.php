<?php

namespace Modules\Core\Interfaces;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\HasMedia;

interface HasMediaLibraryInterface extends HasMedia
{
    public static function storageLimit(): int;

    public function mediaLibraryCollectionName(): string;

    public function mediaLibrary(): MorphMany;

    public function canUploadFile(UploadedFile $file): bool;

    public function removeUnUsedFiles(): int;
}
