<?php

declare(strict_types=1);

use Modules\Catalog\Models\Category;

it('lists categories in their sort order', function (): void {
    Category::factory()->create(['sort_order' => 1, 'name' => ['ar' => 'غدا', 'en' => 'Lunch']]);
    Category::factory()->create(['sort_order' => 0, 'name' => ['ar' => 'فطار', 'en' => 'Breakfast']]);

    $this->getJson('api/v1/categories', ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Breakfast', 'Lunch']);
});

it('shows one category with its description and translations', function (): void {
    $category = Category::factory()->create([
        'name' => ['ar' => 'غدا', 'en' => 'Lunch'],
        'description' => ['ar' => 'أكلات بيت مشبعة', 'en' => 'Filling home meals'],
    ]);

    $this->getJson("api/v1/categories/{$category->id}", ['Accept-Language' => 'ar'])
        ->assertOk()
        ->assertExactJsonStructure(['data' => ['id', 'name', 'description', 'translations' => ['name', 'description'], 'image']])
        ->assertJsonPath('data.name', 'غدا')
        ->assertJsonPath('data.description', 'أكلات بيت مشبعة')
        ->assertJsonPath('data.translations.description.en', 'Filling home meals');
});

it('returns not found for a missing category', function (): void {
    $this->getJson('api/v1/categories/999')
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
});

it('does not need a signed-in user', function (): void {
    Category::factory()->create();

    $this->getJson('api/v1/categories')->assertOk();
    $this->getJson('api/v1/cuisines')->assertOk();
});
