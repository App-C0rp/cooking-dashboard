<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Modules\Recipe\Models\Meal;

it('lists every meal in the admin\'s order, with its slug, name and image', function (): void {
    $iftar = Meal::factory()->create(['name' => ['ar' => 'فطار', 'en' => 'Iftar'], 'slug' => 'iftar']);
    $suhoor = Meal::factory()->create(['name' => ['ar' => 'سحور', 'en' => 'Suhoor'], 'slug' => 'suhoor']);
    $iftar->addMedia(UploadedFile::fake()->image('iftar.jpg'))->toMediaCollection(Meal::IMAGE_COLLECTION);
    Meal::setNewOrder([$suhoor->id, $iftar->id]);

    $response = $this->getJson('api/v1/meals', ['Accept-Language' => 'ar'])
        ->assertOk()
        ->assertExactJsonStructure(['data' => ['*' => ['id', 'slug', 'name', 'image']]])
        ->assertJsonPath('data.*.slug', ['suhoor', 'iftar'])
        ->assertJsonPath('data.1.name', 'فطار')
        ->assertJsonPath('data.0.image', null)
        ->assertJsonMissingPath('meta');

    expect($response->json('data.1.image.url'))->toBeString();
});

it('returns an empty list when there are no meals', function (): void {
    $this->getJson('api/v1/meals')->assertOk()->assertExactJson(['data' => []]);
});
