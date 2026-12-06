<?php

namespace Modules\Core\Services;

use Illuminate\Http\UploadedFile;
use Modules\Core\Interfaces\HasMediaLibraryInterface;
use Modules\Core\Support\OriginalFileNameSanitizer;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class StoreMediaService
{
    public function execute(HasMediaLibraryInterface $model, UploadedFile $file): Media
    {
        if (! $model->canUploadFile($file)) {
            $model->removeUnUsedFiles();
        }

        return $model
            ->addMedia($file)
            ->sanitizingFileName((new OriginalFileNameSanitizer)(...))
            ->toMediaCollection($model->mediaLibraryCollectionName());
    }
}
