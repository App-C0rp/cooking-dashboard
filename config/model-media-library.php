<?php

return [

    'storage_limit' => env('MODEL_MEDIA_STORAGE_LIMIT', 1024 * 1024 * 1024 * 2), // 2GB

    'un_used_file_life_time_minutes' => env('MODEL_MEDIA_UN_USED_FILE_LIFE_TIME', 60), // 1 hour

    'collection_name' => 'media_library',

    'max_image_size' => env('MODEL_MEDIA_MAX_IMAGE_SIZE', 1024 * 1024 * 2), // 2MB

    'max_document_size' => env('MODEL_MEDIA_MAX_DOCUMENT_SIZE', 1024 * 1024 * 25), // 25MB
];
