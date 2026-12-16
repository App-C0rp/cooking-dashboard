<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Models\Cuisine;

beforeEach(function (): void {
    Storage::fake('public');
});

it('lists cuisines in their sort order', function (): void {
    Cuisine::factory()->create(['sort_order' => 2, 'name' => ['ar' => 'هندي']]);
    Cuisine::factory()->create(['sort_order' => 0, 'name' => ['ar' => 'مصري']]);
    Cuisine::factory()->create(['sort_order' => 1, 'name' => ['ar' => 'إيطالي']]);

    $this->getJson('api/v1/cuisines', ['Accept-Language' => 'ar'])
        ->assertOk()
        ->assertJsonPath('data.*.name', ['مصري', 'إيطالي', 'هندي']);
});

it('returns a cuisine in the requested language with all its translations', function (): void {
    Cuisine::factory()->create([
        'name' => ['ar' => 'المطبخ المصري', 'en' => 'Egyptian'],
        'tagline' => ['ar' => 'أصيل', 'en' => 'Authentic'],
        'description' => null,
    ]);

    $this->getJson('api/v1/cuisines', ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Egyptian')
        ->assertJsonPath('data.0.tagline', 'Authentic')
        ->assertJsonPath('data.0.description', null)
        ->assertJsonPath('data.0.translations.name', ['ar' => 'المطبخ المصري', 'en' => 'Egyptian']);
});

it('falls back to Arabic when the English text is missing', function (): void {
    Cuisine::factory()->create(['name' => ['ar' => 'المطبخ الهندي']]);

    $this->getJson('api/v1/cuisines', ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.0.name', 'المطبخ الهندي');
});

it('returns the image through the media resource', function (): void {
    $cuisine = Cuisine::factory()->create();
    $cuisine->addMedia(UploadedFile::fake()->image('egyptian.webp'))->toMediaCollection(Cuisine::IMAGE_COLLECTION);

    $this->getJson('api/v1/cuisines')
        ->assertOk()
        ->assertJsonPath('data.0.image.name', 'egyptian.webp')
        ->assertJsonStructure(['data' => [['image' => ['id', 'name', 'mime_type', 'url', 'order']]]]);
});

it('returns a null image when a cuisine has none', function (): void {
    Cuisine::factory()->create();

    $this->getJson('api/v1/cuisines')
        ->assertOk()
        ->assertJsonPath('data.0.image', null);
});

it('returns an empty list when there are no cuisines', function (): void {
    $this->getJson('api/v1/cuisines')
        ->assertOk()
        ->assertExactJson(['data' => []]);
});

it('loads the images of all cuisines in one query', function (): void {
    Cuisine::factory()->count(5)->create();

    $this->expectsDatabaseQueryCount(2);

    $this->getJson('api/v1/cuisines')->assertOk();
});
