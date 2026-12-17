<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    Storage::fake('public');
});

function recipeWithUploadedVideo(): Recipe
{
    $recipe = Recipe::factory()->create();
    $recipe->addMedia(UploadedFile::fake()->createWithContent('koshari.mp4', 'video'))->toMediaCollection(Recipe::VIDEO_COLLECTION);

    return $recipe->load('video');
}

it('plays an uploaded video from the media library', function (): void {
    $recipe = recipeWithUploadedVideo();

    expect($recipe->hasVideo())->toBeTrue()
        ->and($recipe->isVideoLinked())->toBeFalse()
        ->and($recipe->videoUrl())->toBe($recipe->video->getUrl());
});

it('plays a linked video from the media disk', function (): void {
    $recipe = Recipe::factory()->create(['video_path' => 'videos/koshari.mp4'])->load('video');

    expect($recipe->hasVideo())->toBeTrue()
        ->and($recipe->videoUrl())->toBe(Storage::disk('public')->url('videos/koshari.mp4'));
});

it('has no video without an upload or a link', function (): void {
    $recipe = Recipe::factory()->create()->load('video');

    expect($recipe->hasVideo())->toBeFalse()
        ->and($recipe->videoUrl())->toBeNull();
});

it('deletes the uploaded video when a file is linked instead', function (): void {
    $recipe = recipeWithUploadedVideo();
    $uploadedPath = $recipe->video->getPathRelativeToRoot();

    $recipe->update(['video_path' => 'videos/koshari.mp4']);

    expect($recipe->getMedia(Recipe::VIDEO_COLLECTION))->toBeEmpty();
    Storage::disk('public')->assertMissing($uploadedPath);
});

it('keeps the uploaded video when something else changes', function (): void {
    $recipe = recipeWithUploadedVideo();

    $recipe->update(['cook_minutes' => 15]);

    expect($recipe->getMedia(Recipe::VIDEO_COLLECTION))->toHaveCount(1);
});

it('keeps an uploaded image and video side by side', function (): void {
    $recipe = recipeWithUploadedVideo();
    $recipe->addMedia(UploadedFile::fake()->image('koshari.webp'))->toMediaCollection(Recipe::IMAGE_COLLECTION);

    expect($recipe->getMedia(Recipe::IMAGE_COLLECTION))->toHaveCount(1)
        ->and($recipe->getMedia(Recipe::VIDEO_COLLECTION))->toHaveCount(1);
});
