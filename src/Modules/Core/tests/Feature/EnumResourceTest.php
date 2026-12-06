<?php

use Illuminate\Support\Facades\Route;
use Modules\Core\Enums\AttachmentType;
use Modules\Core\Http\Resources\V1\EnumResource;

beforeEach(function () {
    Route::get('api/testing/attachment-types', fn () => EnumResource::collection(AttachmentType::cases()));
});

it('returns every case as value and label in the requested language', function (string $locale, string $imageLabel) {
    $this->getJson('api/testing/attachment-types', ['Accept-Language' => $locale])
        ->assertOk()
        ->assertJsonPath('data.0', ['value' => 'image', 'label' => $imageLabel])
        ->assertJsonCount(count(AttachmentType::cases()), 'data');
})->with([
    'arabic' => ['ar', 'صورة'],
    'english' => ['en', 'Image'],
]);
