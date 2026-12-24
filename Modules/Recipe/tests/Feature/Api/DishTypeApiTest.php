<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Modules\Recipe\Models\DishType;

it('lists every dish type in the admin\'s order, with its name and image', function (): void {
    $desserts = DishType::factory()->create(['name' => ['ar' => 'الحلويات', 'en' => 'Desserts']]);
    $soups = DishType::factory()->create(['name' => ['ar' => 'الشوربات', 'en' => 'Soups']]);
    $desserts->addMedia(UploadedFile::fake()->image('desserts.jpg'))->toMediaCollection(DishType::IMAGE_COLLECTION);
    DishType::setNewOrder([$soups->id, $desserts->id]);

    $this->getJson('api/v1/dish-types', ['Accept-Language' => 'ar'])
        ->assertOk()
        ->assertExactJsonStructure(['data' => ['*' => ['id', 'name', 'translations', 'image']]])
        ->assertJsonPath('data.*.id', [$soups->id, $desserts->id])
        ->assertJsonPath('data.1.name', 'الحلويات')
        ->assertJsonPath('data.1.translations.name.en', 'Desserts')
        ->assertJsonPath('data.0.image', null)
        ->assertJsonMissingPath('meta');

    expect($this->getJson('api/v1/dish-types')->json('data.1.image.url'))->toBeString();
});

it('returns an empty list when there are no dish types', function (): void {
    $this->getJson('api/v1/dish-types')->assertOk()->assertExactJson(['data' => []]);
});
