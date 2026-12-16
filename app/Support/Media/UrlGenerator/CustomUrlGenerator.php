<?php

namespace App\Support\Media\UrlGenerator;

use Spatie\MediaLibrary\Support\UrlGenerator\DefaultUrlGenerator;

class CustomUrlGenerator extends DefaultUrlGenerator
{
    public function getUrl(): string
    {
        if (config('media-library.is_secure_url')) {
            return $this->getTemporaryUrl(
                now()->addSeconds((int) config('media-library.temporary_url_duration')),
                ['version' => 'v4']
            );
        }

        return parent::getUrl();
    }
}
